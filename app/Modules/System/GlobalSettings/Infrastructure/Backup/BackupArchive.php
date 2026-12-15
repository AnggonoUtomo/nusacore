<?php

namespace App\Modules\System\GlobalSettings\Infrastructure\Backup;

use JsonException;
use ZipArchive;

class BackupArchive
{
    private const CHUNK = 1048576;

    public function __construct(private BackupStore $store) {}

    public function encrypt(string $source, string $destination): void
    {
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->store->key());
        $in = fopen($source, 'rb');
        $out = fopen($destination, 'xb');
        if (! $in || ! $out) {
            throw new BackupFailure('Arsip belum dapat ditulis.');
        }
        try {
            fwrite($out, 'NCB1'.$header);
            while (! feof($in)) {
                $plain = fread($in, self::CHUNK);
                if ($plain === false) {
                    throw new BackupFailure('Arsip belum dapat dibaca.');
                }
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $plain);
                fwrite($out, pack('N', strlen($cipher)).$cipher);
            }
            $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            fwrite($out, pack('N', strlen($cipher)).$cipher);
            chmod($destination, 0600);
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    public function decrypt(string $source, string $destination): void
    {
        if (! is_file($source) || filesize($source) > config('backup.max_bytes')) {
            throw new BackupFailure('Ukuran arsip tidak didukung.');
        }
        $in = fopen($source, 'rb');
        $out = fopen($destination, 'xb');
        try {
            if (fread($in, 4) !== 'NCB1') {
                throw new BackupFailure('Format arsip tidak didukung.');
            }
            $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw new BackupFailure('Arsip terpotong.');
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->store->key());
            while (! feof($in)) {
                $length = fread($in, 4);
                if (strlen($length) !== 4 || ($size = unpack('N', $length)[1]) < 17 || $size > self::CHUNK + 17) {
                    throw new BackupFailure('Arsip terpotong atau rusak.');
                }
                $cipher = '';
                while (strlen($cipher) < $size && ! feof($in)) {
                    $cipher .= fread($in, $size - strlen($cipher));
                }
                $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher);
                if ($result === false) {
                    throw new BackupFailure('Arsip rusak atau kunci aplikasi berbeda.');
                }
                [$plain, $tag] = $result;
                fwrite($out, $plain);
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    if (fread($in, 1) !== '') {
                        throw new BackupFailure('Arsip memiliki data tambahan.');
                    }

                    return;
                }
            }
            throw new BackupFailure('Arsip terpotong.');
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    public function extract(string $path, string $directory): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new BackupFailure('Isi arsip tidak dapat dibuka.');
        }
        try {
            $meta = $zip->statName('manifest.json');
            if (! $meta || $meta['size'] > 16777216) {
                throw new BackupFailure('Daftar isi arsip terlalu besar atau tidak tersedia.');
            }
            try {
                $manifest = json_decode($zip->getFromName('manifest.json') ?: '', true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new BackupFailure('Daftar isi arsip tidak dapat dibaca.');
            }
            if (($manifest['format'] ?? null) !== 1 || ! is_array($manifest['files'] ?? null) || ! isset($manifest['files']['database.dump'])
                || $zip->numFiles !== count($manifest['files']) + 1 || $zip->numFiles > config('backup.max_files')) {
                throw new BackupFailure('Daftar isi arsip tidak sesuai.');
            }
            foreach ($manifest['files'] as $digest) {
                if (! is_string($digest) || ! preg_match('/^[a-f0-9]{64}$/D', $digest)) {
                    throw new BackupFailure('Sidik isi arsip tidak sesuai.');
                }
            }
            $total = 0;
            $seen = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                $total += $stat['size'];
                if (isset($seen[$name]) || $total > config('backup.max_bytes') || str_contains($name, '\\') || str_contains($name, '..')
                    || ($name !== 'manifest.json' && $name !== 'database.dump' && ! preg_match('~^media/[a-zA-Z0-9_./-]+$~D', $name))
                    || str_contains($name, '//') || str_starts_with($name, '/') || ($name !== 'manifest.json' && ! isset($manifest['files'][$name]))) {
                    throw new BackupFailure('Jalur atau ukuran isi arsip tidak diizinkan.');
                }
                $seen[$name] = true;
                if ($name === 'manifest.json') {
                    continue;
                }
                $target = $directory.'/'.$name;
                if (! is_dir(dirname($target))) {
                    mkdir(dirname($target), 0700, true);
                }
                $stream = $zip->getStream($name);
                $output = fopen($target, 'xb');
                stream_copy_to_stream($stream, $output);
                fclose($stream);
                fclose($output);
                if (! hash_equals($manifest['files'][$name], hash_file('sha256', $target))) {
                    throw new BackupFailure('Integritas isi arsip tidak sesuai.');
                }
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }
}
