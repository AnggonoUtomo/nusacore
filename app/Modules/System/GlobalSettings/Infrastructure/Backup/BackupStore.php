<?php

namespace App\Modules\System\GlobalSettings\Infrastructure\Backup;

use Illuminate\Filesystem\Filesystem;

class BackupStore
{
    public function root(): string
    {
        $root = rtrim(config('backup.root'), '/\\');
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new BackupFailure('Penyimpanan backup tidak tersedia.');
        }
        $root = realpath($root);
        $normalized = strtolower(str_replace('\\', '/', $root));
        $public = strtolower(str_replace('\\', '/', realpath(public_path()) ?: public_path()));
        $mediaRoot = config('filesystems.disks.media_private.root');
        $media = strtolower(str_replace('\\', '/', rtrim(realpath($mediaRoot) ?: $mediaRoot, '/\\')));
        if ($normalized === $public || str_starts_with($normalized.'/', $public.'/')
            || $normalized === $media || str_starts_with($normalized.'/', $media.'/') || str_starts_with($media.'/', $normalized.'/')) {
            throw new BackupFailure('Penyimpanan backup harus privat dan terpisah dari direktori media/public.');
        }

        return $root;
    }

    public function path(string $name): string
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+(?:\.(?:json|ncb|lock))?$/D', $name)) {
            throw new BackupFailure('Identitas backup tidak sah.');
        }

        return $this->root().DIRECTORY_SEPARATOR.$name;
    }

    public function key(): string
    {
        $key = config('app.key');
        if (! is_string($key) || strlen($key) < 32) {
            throw new BackupFailure('Kunci aplikasi belum tersedia.');
        }

        return hash('sha256', 'nusacore-backup-v1:'.$key, true);
    }

    public function read(string $name, array $default = []): array
    {
        $path = $this->path($name.'.json');
        if (! is_file($path)) {
            return $default;
        }
        $envelope = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        if (! is_string($envelope['payload'] ?? null) || ! is_string($envelope['mac'] ?? null)
            || ! hash_equals(hash_hmac('sha256', $envelope['payload'], $this->key()), $envelope['mac'])) {
            throw new BackupFailure('Integritas catatan backup tidak sesuai.');
        }

        return json_decode($envelope['payload'], true, 64, JSON_THROW_ON_ERROR);
    }

    public function write(string $name, array $value): void
    {
        $payload = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $path = $this->path($name.'.json');
        $temporary = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        if (file_put_contents($temporary, json_encode(['payload' => $payload, 'mac' => hash_hmac('sha256', $payload, $this->key())], JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new BackupFailure('Catatan backup belum tersimpan.');
        }
        chmod($temporary, 0600);
        if (! rename($temporary, $path)) {
            throw new BackupFailure('Catatan backup belum tersimpan.');
        }
    }

    public function records(string $prefix): array
    {
        $rows = [];
        foreach (glob($this->path($prefix).'-*.json') ?: [] as $path) {
            $rows[] = $this->read(pathinfo($path, PATHINFO_FILENAME));
        }
        usort($rows, fn ($a, $b) => strcmp($b['id'], $a['id']));

        return $rows;
    }

    public function locked(callable $action): mixed
    {
        $lock = fopen($this->path('operations.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if ($lock) {
                fclose($lock);
            }
            throw new BackupFailure('Proses backup atau restore sedang berjalan. Coba kembali setelah selesai.');
        }
        try {
            return $action();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function cleanWork(string $path): void
    {
        $root = realpath($this->root());
        $resolved = realpath($path);
        if ($resolved && dirname($resolved) === $root && preg_match('/^work-[a-f0-9]{24}$/D', basename($resolved)) && ! is_link($path)) {
            (new Filesystem)->deleteDirectory($resolved);
        }
    }
}
