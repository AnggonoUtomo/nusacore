<?php

namespace App\Core\Console\Commands;

use App\Core\Application\Queries\CheckCompatibility;
use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ReadinessCommand extends Command
{
    protected $signature = 'nusacore:readiness {--json : Keluaran tanpa rahasia}';

    protected $description = 'Menilai kesiapan instalasi ini tanpa menetapkan server, OS atau domain';

    public function handle(SystemDiagnostics $diagnostics, CheckCompatibility $compatibility, BackupManager $backups): int
    {
        $report = $diagnostics->inspect();
        $node = collect($report['checks'])->firstWhere('key', 'runtime')['values']['Node.js'] ?? null;
        $report['checks'] = [...$report['checks'], ...$compatibility(nodeVersion: $node)];
        $state = $backups->workspace();
        $runtimePath = storage_path('app/private/runtime.json');
        $runtime = is_file($runtimePath) ? json_decode(file_get_contents($runtimePath), true) : [];
        $active = ($runtime['root'] ?? null) === base_path() && time() - ($runtime['observed_at'] ?? 0) < 30;
        $report['checks'][] = ['key' => 'runtime_supervisor', 'name' => 'Pengawas layanan', 'status' => $active ? 'healthy' : 'warning', 'message' => $active ? 'Sinyal pengawas aplikasi ini masih baru.' : 'Pengawas belum terbukti aktif.', 'advice' => 'Pasang autostart sesuai OS dan buktikan kembali setelah restart/login.'];
        $autostart = $this->autostartConfigured();
        $report['checks'][] = ['key' => 'autostart', 'name' => 'Autostart OS', 'status' => $autostart ? 'healthy' : 'warning', 'message' => $autostart ? 'Registrasi autostart aplikasi ini ditemukan pada OS.' : 'Registrasi autostart belum dapat dibuktikan pada akun/OS ini.', 'advice' => 'Windows: installer runtime pada pengguna yang tepat. systemd: aktifkan unit aplikasi dan atur RUNTIME_SERVICE_UNIT. Uji restart/login secara terpisah.'];
        $enabled = $state['schedule']['enabled'] && $state['worker_active'];
        $report['checks'][] = ['key' => 'automatic_backup', 'name' => 'Backup otomatis', 'status' => $enabled ? 'healthy' : 'warning', 'message' => $enabled ? 'Jadwal harian aktif dan pelaksana memberikan sinyal.' : 'Jadwal atau pelaksana backup belum aktif.', 'advice' => 'Atur jadwal pada Pengaturan Global, lalu periksa riwayat dan salinan di luar mesin.'];
        $report['ready'] = collect($report['checks'])->every(fn ($check) => $check['status'] === 'healthy');
        $report['scope'] = 'Instalasi yang sedang diperiksa; tidak membuktikan lingkungan lain, reboot, atau penyimpanan luar mesin.';
        unset($report['summary']);
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(['Pemeriksaan', 'Status', 'Keterangan'], array_map(fn ($check) => [$check['name'], $check['status'], $check['message']], $report['checks']));
            $this->line($report['scope']);
        }

        return $report['ready'] ? self::SUCCESS : self::FAILURE;
    }

    private function autostartConfigured(): bool
    {
        try {
            if (PHP_OS_FAMILY === 'Windows') {
                $entry = 'NusaCore-'.strtoupper(substr(hash('sha256', strtolower(base_path())), 0, 12));
                $process = new Process(['reg.exe', 'query', 'HKCU\\Software\\Microsoft\\Windows\\CurrentVersion\\Run', '/v', $entry], base_path(), null, null, 3);
                $process->setOptions(['create_new_console' => false]);
                $process->run();

                return $process->isSuccessful() && str_contains($process->getOutput(), base_path()) && str_contains($process->getOutput(), 'start-windows.ps1');
            }
            $unit = config('runtime.service_unit');
            if (PHP_OS_FAMILY === 'Linux' && is_string($unit) && preg_match('/^[a-zA-Z0-9_-]+\.service$/D', $unit)) {
                $process = new Process(['systemctl', 'is-enabled', $unit], base_path(), null, null, 3);
                $process->run();

                return $process->isSuccessful() && trim($process->getOutput()) === 'enabled';
            }
        } catch (\Throwable) {
            // Absence or lack of access is reported honestly, never repaired by a probe.
        }

        return false;
    }
}
