<?php

namespace App\Core\Application\Queries;

use Composer\Semver\VersionParser;
use RuntimeException;
use Throwable;

class ApplicationVersion
{
    public const FOUNDATION = '1.0.0';

    public const BLUEPRINT = '1.0.2';

    public const SCHEMA = 13;

    public function read(?string $root = null): array
    {
        try {
            $path = ($root ?? base_path()).'/nusacore.json';
            if (! is_file($path)) {
                throw new RuntimeException;
            }
            $value = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            if (($value['product'] ?? null) !== 'NusaCore' || ! is_int($value['schema_version'] ?? null) || $value['schema_version'] < 1) {
                throw new RuntimeException;
            }
            foreach (['version', 'blueprint_version'] as $key) {
                if (! is_string($value[$key] ?? null)) {
                    throw new RuntimeException;
                }
                (new VersionParser)->normalize($value[$key]);
            }

            return ['product' => $value['product'], 'version' => $value['version'], 'blueprint_version' => $value['blueprint_version'], 'schema_version' => $value['schema_version']];
        } catch (Throwable) {
            throw new RuntimeException('Manifest versi tidak tersedia atau tidak sah; pulihkan dari commit yang ditinjau tanpa menjalankan migrasi otomatis.');
        }
    }
}
