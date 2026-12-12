<?php

namespace App\Core\Modules;

use App\Core\Features\ModuleAvailability;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Throwable;

class ModuleCatalog
{
    private ?array $snapshot = null;

    public function all(): array
    {
        if ($this->snapshot !== null) {
            return $this->snapshot;
        }
        $paths = [...glob(app_path('Modules/*/*/module.php')), ...glob(app_path('Core/*/module.php'))];
        sort($paths, SORT_STRING);
        $definitions = [];
        foreach ($paths as $path) {
            $resolved = realpath($path);
            if (! $resolved || ! str_starts_with($resolved, realpath(app_path()).DIRECTORY_SEPARATOR)) {
                throw new LogicException('Lokasi manifest berada di luar kode aplikasi.');
            }
            try {
                $definition = require $resolved;
            } catch (Throwable) {
                throw new LogicException('Manifest modul gagal dibaca. Periksa kode manifest.');
            }
            if (! is_array($definition)) {
                throw new LogicException('Manifest modul harus berupa definisi array.');
            }
            foreach ($definition['routes'] ?? [] as $route) {
                $routePath = is_string($route) ? realpath(dirname($resolved).DIRECTORY_SEPARATOR.$route) : false;
                if (! $routePath || ! str_starts_with($routePath, dirname($resolved).DIRECTORY_SEPARATOR)) {
                    throw new LogicException('Berkas rute manifest tidak tersedia atau keluar dari modul.');
                }
            }
            $definitions[] = $definition;
        }

        return $this->snapshot = $this->validate($definitions);
    }

    /** Validasi murni, juga dipakai pengujian tanpa menulis manifest runtime. */
    public function validate(array $definitions): array
    {
        $items = $permissions = $features = $providers = [];
        foreach ($definitions as $d) {
            foreach (['key', 'name', 'namespace', 'version'] as $field) {
                if (! is_string($d[$field] ?? null) || $d[$field] === '') {
                    throw new LogicException('Identitas manifest belum lengkap.');
                }
            }
            if (! preg_match('/^[a-z][a-z0-9-]*(\.[a-z][a-z0-9-]*)+$/', $d['key']) || isset($items[$d['key']]) || ! is_bool($d['enabled'] ?? null)) {
                throw new LogicException('Kunci/status manifest tidak sah atau terduplikasi.');
            }
            if (! preg_match('/^App\\\\(?:Modules|Core)\\\\[A-Za-z][A-Za-z0-9_]*(?:\\\\[A-Za-z][A-Za-z0-9_]*)*$/', $d['namespace']) || ! preg_match('/^\d+\.\d+\.\d+(?:-[a-zA-Z0-9.-]+)?$/', $d['version'])) {
                throw new LogicException('Ruang nama atau versi manifest tidak sah.');
            }
            foreach (['providers', 'dependencies', 'routes', 'permissions', 'navigation', 'features', 'capabilities', 'health'] as $field) {
                if (! is_array($d[$field] ?? null)) {
                    throw new LogicException('Daftar pada manifest belum lengkap.');
                }
            }
            foreach ($d['providers'] as $provider) {
                if (! is_string($provider) || ! is_subclass_of($provider, ServiceProvider::class) || isset($providers[$provider])) {
                    throw new LogicException('Penyedia layanan manifest tidak sah.');
                }
                $providers[$provider] = true;
            }
            foreach ($d['permissions'] as $permission) {
                if (! is_string($permission) || ! preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*){2,}$/', $permission) || isset($permissions[$permission])) {
                    throw new LogicException('Izin manifest tidak sah atau terduplikasi.');
                }
                $permissions[$permission] = true;
            }
            foreach ($d['features'] as $key => $feature) {
                if (! is_string($key) || isset($features[$key]) || ! is_array($feature) || ! is_array($feature['dependencies'] ?? null)) {
                    throw new LogicException('Penanda fitur manifest tidak sah atau terduplikasi.');
                }
                $features[$key] = true;
            }
            $items[$d['key']] = $d;
        }
        ksort($items);
        foreach ($items as $d) {
            foreach ([...$d['dependencies'], ...array_merge([], ...array_column($d['features'], 'dependencies'))] as $dependency) {
                if (! is_string($dependency) || ! isset($items[$dependency])) {
                    throw new LogicException('Dependensi manifest tidak tersedia.');
                }
            }
            foreach ($d['navigation'] as $nav) {
                if (! is_array($nav)) {
                    throw new LogicException('Definisi navigasi manifest tidak sah.');
                }
                foreach (['route', 'label', 'icon', 'group', 'permission'] as $field) {
                    if (! is_string($nav[$field] ?? null) || $nav[$field] === '') {
                        throw new LogicException('Navigasi manifest belum lengkap.');
                    }
                }
                if (! isset($permissions[$nav['permission']]) || (isset($nav['subject']) && (! is_string($nav['subject']) || ! class_exists($nav['subject']))) || (isset($nav['ability']) && (! is_string($nav['ability']) || ! isset($nav['subject'])))) {
                    throw new LogicException('Izin/subjek navigasi manifest tidak tersedia.');
                }
            }
        }
        $ordered = $visiting = [];
        $visit = function (string $key) use (&$visit, &$ordered, &$visiting, $items): void {
            if (isset($ordered[$key])) {
                return;
            }
            if (isset($visiting[$key])) {
                throw new LogicException('Siklus dependensi manifest terdeteksi.');
            }
            $visiting[$key] = true;
            foreach ($items[$key]['dependencies'] as $dependency) {
                $visit($dependency);
            }
            unset($visiting[$key]);
            $ordered[$key] = $items[$key];
        };
        foreach (array_keys($items) as $key) {
            $visit($key);
        }

        return $ordered;
    }

    public function validateNavigation(callable $hasRoute): void
    {
        foreach ($this->all() as $key => $d) {
            if (! app(ModuleAvailability::class)->active($key)) {
                continue;
            }
            foreach ($d['navigation'] as $nav) {
                if (! $hasRoute($nav['route'])) {
                    throw new LogicException('Rute navigasi manifest tidak terdaftar.');
                }
            }
        }
    }
}
