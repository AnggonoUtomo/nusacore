<?php

namespace App\Core\Tables;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PruneTableExports extends Command
{
    protected $signature = 'nusacore:prune-table-exports {--dry-run : Tampilkan jumlah tanpa menghapus berkas}';

    protected $description = 'Membersihkan hanya berkas ekspor tabel privat yang kedaluwarsa';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $base = $disk->path('table-exports');
        if (! is_dir($base)) {
            $this->info('Tidak ada berkas ekspor kedaluwarsa.');

            return self::SUCCESS;
        }
        $root = realpath($base);
        if (is_link($base) || dirname($root) !== realpath($disk->path(''))) {
            $this->error('Lokasi ekspor tidak aman; pembersihan dibatalkan.');

            return self::FAILURE;
        }
        $count = 0;
        foreach (new \DirectoryIterator($root) as $owner) {
            if ($owner->isDot() || $owner->isLink() || ! $owner->isDir() || ! Str::isUlid($owner->getFilename())) {
                continue;
            }
            foreach (new \DirectoryIterator($owner->getRealPath()) as $file) {
                if ($file->isLink() || ! $file->isFile() || ! preg_match('/^[0-9A-HJKMNP-TV-Z]{26}\.csv$/D', $file->getFilename())
                    || dirname($file->getRealPath()) !== $owner->getRealPath()) {
                    continue;
                }
                $manifestPath = $file->getRealPath().'.json';
                if (! is_file($manifestPath) || is_link($manifestPath)) {
                    continue;
                }
                $manifest = json_decode(file_get_contents($manifestPath), true);
                if (! is_array($manifest) || ($manifest['owner'] ?? null) !== $owner->getFilename()
                    || ($manifest['id'] ?? null) !== substr($file->getFilename(), 0, -4)
                    || ! is_int($manifest['expires_at'] ?? null) || $manifest['expires_at'] > now()->timestamp
                    || ! is_string($manifest['sha256'] ?? null) || ! is_string($manifest['signature'] ?? null)
                    || ! hash_equals(app(TableExports::class)->manifestSignature($manifest), $manifest['signature'])
                    || ! hash_equals(hash_file('sha256', $file->getRealPath()), $manifest['sha256'])) {
                    continue;
                }
                if (! $this->option('dry-run') && ! unlink($file->getRealPath())) {
                    $this->error('Berkas ekspor tidak dapat dibersihkan.');

                    return self::FAILURE;
                }
                if (! $this->option('dry-run')) {
                    unlink($manifestPath);
                }
                $count++;
            }
        }
        $this->info(($this->option('dry-run') ? 'Simulasi: ' : 'Dibersihkan: ').$count.' berkas ekspor kedaluwarsa.');

        return self::SUCCESS;
    }
}
