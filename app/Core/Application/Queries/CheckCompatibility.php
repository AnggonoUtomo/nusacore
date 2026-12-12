<?php

namespace App\Core\Application\Queries;

use App\Core\Support\MigrationPaths;
use Composer\InstalledVersions;
use Composer\Semver\Semver;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class CheckCompatibility
{
    public function __construct(private ApplicationVersion $version) {}

    public function __invoke(?string $root = null, ?string $nodeVersion = null): array
    {
        $root ??= base_path();
        $checks = [];
        $add = function (string $key, string $name, bool $ok, string $advice) use (&$checks): void {
            $checks[] = ['key' => 'compatibility.'.$key, 'name' => $name, 'status' => $ok ? 'healthy' : 'critical', 'message' => $ok ? 'Sesuai dengan baseline kode dan dependensi.' : 'Ketidakcocokan terdeteksi; peningkatan otomatis dihentikan.', 'advice' => $advice, 'values' => []];
        };
        try {
            $v = $this->version->read($root);
            $ok = $v['version'] === ApplicationVersion::FOUNDATION && $v['blueprint_version'] === ApplicationVersion::BLUEPRINT && $v['schema_version'] === ApplicationVersion::SCHEMA;
        } catch (Throwable) {
            $ok = false;
        }
        $add('manifest', 'Kompatibilitas manifest', $ok, 'Cocokkan nusacore.json dengan versi kode yang ditinjau; jangan mengubah angka untuk menutupi ketidakcocokan.');
        try {
            $composer = $this->json($root.'/composer.json');
            $lock = $this->json($root.'/composer.lock');
            $locked = array_column($lock['packages'], 'version', 'name');
            $required = $composer['require'];
            $ok = is_array($required) && $required !== [];
            foreach ($required as $name => $constraint) {
                if ($name === 'php') {
                    $ok = $ok && Semver::satisfies(PHP_VERSION, $constraint);
                } elseif (str_starts_with($name, 'ext-')) {
                    $ok = $ok && extension_loaded(substr($name, 4));
                } else {
                    $version = InstalledVersions::isInstalled($name) ? InstalledVersions::getPrettyVersion($name) : null;
                    $ok = $ok && isset($locked[$name]) && $version === $locked[$name] && Semver::satisfies($version, $constraint);
                }
            }
            foreach ($lock['packages'] as $package) {
                $ok = $ok && InstalledVersions::isInstalled($package['name']) && InstalledVersions::getPrettyVersion($package['name']) === $package['version'];
                foreach ($package['require'] ?? [] as $name => $constraint) {
                    if ($name === 'php') {
                        $ok = $ok && Semver::satisfies(PHP_VERSION, $constraint);
                    } elseif (str_starts_with($name, 'ext-')) {
                        $ok = $ok && extension_loaded(substr($name, 4));
                    }
                }
            }
        } catch (Throwable) {
            $ok = false;
        }
        $add('php_dependencies', 'Kompatibilitas PHP/dependensi', $ok, 'Periksa versi PHP, ekstensi, composer.json, lock dan paket terpasang secara manual; jangan menjalankan composer update otomatis.');
        try {
            $npm = $this->json($root.'/package-lock.json');
            $ok = is_array($npm['packages'] ?? null);
            foreach (array_merge($composer['require'] ?? [], $composer['require-dev'] ?? [], array_column($lock['packages-dev'] ?? [], 'version', 'name'), $locked ?? [], array_fill_keys(InstalledVersions::getInstalledPackages(), 'installed')) as $name => $_) {
                if (in_array($name, ['laravel/wayfinder', 'laravel/boost'], true)) {
                    $ok = false;
                }
            }
            $package = $this->json($root.'/package.json');
            foreach (array_merge(array_keys($npm['packages'] ?? []), array_keys($package['dependencies'] ?? []), array_keys($package['devDependencies'] ?? [])) as $path) {
                if (preg_match('~(?:^|node_modules/)(?:laravel/(?:wayfinder|boost)|@laravel/(?:vite-plugin-wayfinder|boost))$~', $path)) {
                    $ok = false;
                }
            }
        } catch (Throwable) {
            $ok = false;
        }
        $add('forbidden_packages', 'Paket terlarang', $ok, 'Hapus dependensi terlarang melalui perubahan yang ditinjau; entri conflict Composer merupakan pelindung dan tetap dipertahankan.');
        try {
            $package = $this->json($root.'/package.json');
            $ok = true;
            foreach (array_merge($package['dependencies'], $package['devDependencies']) as $name => $constraint) {
                $entry = $npm['packages']['node_modules/'.$name] ?? null;
                $installed = $this->json($root.'/node_modules/'.$name.'/package.json');
                $ok = $ok && isset($entry['version']) && $installed['version'] === $entry['version'] && Semver::satisfies($entry['version'], $constraint);
            }
            // Composer Semver dan rentang engine npm berbeda; batas Node diambil
            // dari engine Vite yang dikunci, tanpa mengeksekusi npm dari diagnostik.
            $engine = $npm['packages']['node_modules/vite']['engines']['node'] ?? null;
            $nodeOk = is_string($nodeVersion) && preg_match('/^\d+\.\d+\.\d+$/', $nodeVersion) && is_string($engine) && version_compare($nodeVersion, '22', '>=');
            if ($nodeOk) {
                $nodeOk = collect(explode('||', $engine))->contains(fn ($range) => Semver::satisfies($nodeVersion, trim($range)));
            }
            $ok = $ok && $nodeOk;
        } catch (Throwable) {
            $ok = false;
        }
        $add('node_dependencies', 'Kompatibilitas Node/dependensi', $ok, 'Cocokkan Node dengan engine Vite, package-lock.json dan paket terpasang. Lingkungan build/SSR lengkap diperlukan untuk pemeriksaan ini.');
        try {
            $files = app(MigrationPaths::class)->files($root);
            $ran = app('migration.repository')->getRan();
            $ok = DB::connection()->getDriverName() === 'pgsql' && count($files) === ApplicationVersion::SCHEMA && array_diff(array_keys($files), $ran) === [];
        } catch (Throwable) {
            $ok = false;
        }
        $add('schema', 'Kompatibilitas skema', $ok, 'Periksa status migrasi dan cadangan terlebih dahulu; perintah ini tidak menjalankan migrasi atau rollback.');

        return $checks;
    }

    private function json(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException;
        }
        $value = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($value)) {
            throw new RuntimeException;
        }

        return $value;
    }
}
