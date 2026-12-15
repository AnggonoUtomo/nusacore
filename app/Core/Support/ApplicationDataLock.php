<?php

namespace App\Core\Support;

use RuntimeException;

class ApplicationDataLock
{
    public function acquire(bool $exclusive = false, int $seconds = 120): mixed
    {
        $path = storage_path('app/private/application-data.lock');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        $handle = fopen($path, 'c');
        if (! $handle) {
            throw new RuntimeException('Pengunci data aplikasi tidak tersedia.');
        }
        $deadline = microtime(true) + $seconds;
        do {
            if (flock($handle, ($exclusive ? LOCK_EX : LOCK_SH) | LOCK_NB)) {
                return $handle;
            }
            usleep(100000);
        } while (microtime(true) < $deadline);
        fclose($handle);
        throw new RuntimeException('Masih ada permintaan atau pekerjaan aktif. Data belum dapat dikunci.');
    }

    public function release(mixed $handle): void
    {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
