<?php

namespace App\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class RuntimeCommand extends Command
{
    protected $signature = 'nusacore:runtime {--node= : Jalur executable Node.js} {--stop : Hentikan layanan setelah tugas terjadwal selesai}';

    protected $description = 'Mengawasi worker, SSR dan penjadwal hanya untuk direktori aplikasi ini';

    public function handle(): int
    {
        $root = storage_path('app/private');
        $stop = $root.'/runtime-stop';
        if ($this->option('stop')) {
            file_put_contents($stop, (string) time(), LOCK_EX);
            $waitLock = fopen($root.'/runtime.lock', 'c');
            $deadline = time() + 3600;
            while (time() < $deadline) {
                if (flock($waitLock, LOCK_EX | LOCK_NB)) {
                    if (is_file($stop)) {
                        unlink($stop);
                    }
                    flock($waitLock, LOCK_UN);
                    fclose($waitLock);

                    return self::SUCCESS;
                }
                usleep(250000);
            }
            fclose($waitLock);
            $this->error('Proses terjadwal masih berjalan. Jangan hentikan paksa pemulihan.');

            return self::FAILURE;
        }
        $lock = fopen($root.'/runtime.lock', 'c');
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->error('Pengawas runtime aplikasi ini sudah aktif.');

            return self::FAILURE;
        }
        if (is_file($stop)) {
            unlink($stop);
        }
        if (extension_loaded('pcntl')) {
            $this->trap(fn () => [SIGINT, SIGTERM], fn () => file_put_contents($stop, (string) time(), LOCK_EX));
        }
        $node = $this->option('node') ?: (new ExecutableFinder)->find('node');
        if (config('inertia.ssr.enabled') && (! $node || ! is_file($node) || ! is_file(base_path('bootstrap/ssr/app.js')))) {
            $this->error('Executable Node.js atau bundel SSR belum tersedia.');

            return self::FAILURE;
        }
        $children = [];
        $minute = null;
        $nextSsrProbe = 0;
        $lastWrite = 0;
        $start = function (string $key, array $arguments) use (&$children): void {
            $process = new Process($arguments, base_path(), null, null, null);
            $process->setOptions(['create_new_console' => false]);
            $process->disableOutput();
            $process->start();
            $children[$key] = $process;
        };
        try {
            while (! is_file($stop)) {
                if (! isset($children['queue']) || ! $children['queue']->isRunning()) {
                    $start('queue', [PHP_BINARY, base_path('artisan'), 'queue:work', 'database', '--queue=table-exports', '--sleep=2', '--tries=1', '--timeout=60', '--max-time=3600']);
                }
                if ($minute !== date('Y-m-d H:i') && (! isset($children['scheduler']) || ! $children['scheduler']->isRunning())) {
                    $minute = date('Y-m-d H:i');
                    $start('scheduler', [PHP_BINARY, base_path('artisan'), 'schedule:run', '--no-interaction']);
                }
                if (config('inertia.ssr.enabled') && time() >= $nextSsrProbe && (! isset($children['ssr']) || ! $children['ssr']->isRunning())) {
                    $nextSsrProbe = time() + 15;
                    try {
                        $healthy = Http::connectTimeout(1)->timeout(2)->get(rtrim(config('inertia.ssr.url'), '/').'/health')->json('status') === 'OK';
                    } catch (\Throwable) {
                        $healthy = false;
                    }
                    // An existing listener is never stopped or taken over by this command.
                    if (! $healthy) {
                        $start('ssr', [$node, base_path('bootstrap/ssr/app.js')]);
                    }
                }
                if (time() - $lastWrite >= 5) {
                    $lastWrite = time();
                    file_put_contents($root.'/runtime.json', json_encode(['root' => base_path(), 'pid' => getmypid(), 'observed_at' => time(),
                        'children' => array_map(fn ($child) => $child->isRunning() ? $child->getPid() : null, $children)], JSON_THROW_ON_ERROR), LOCK_EX);
                }
                sleep(1);
            }
            // A restore must never be killed midway by a routine stop/restart.
            if (isset($children['scheduler']) && $children['scheduler']->isRunning()) {
                $children['scheduler']->wait();
            }
        } finally {
            foreach ($children as $child) {
                if ($child->isRunning()) {
                    $child->stop(65);
                }
            }
            if (is_file($stop)) {
                unlink($stop);
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return self::SUCCESS;
    }
}
