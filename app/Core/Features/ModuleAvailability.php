<?php

namespace App\Core\Features;

class ModuleAvailability
{
    public const MODULES = ['UserManagement', 'AccessControl', 'LoginLog', 'AuditLog', 'Identity', 'GlobalSettings', 'Impersonation'];

    public function manifests(): array
    {
        $items = [];
        foreach (self::MODULES as $name) {
            $path = app_path('Modules/System/'.$name.'/module.php');
            if (is_file($path)) {
                $manifest = require $path;
                $items[$manifest['key']] = $manifest;
            }
        }
        $items['core.application-shell'] = require app_path('Core/ApplicationShell/module.php');

        return $items;
    }

    public function active(string $key, array $visited = []): bool
    {
        $manifest = $this->manifests()[$key] ?? null;
        if (! $manifest || ! $manifest['enabled'] || in_array($key, $visited, true)) {
            return false;
        }
        foreach ($manifest['dependencies'] as $dependency) {
            if (! $this->active($dependency, [...$visited, $key])) {
                return false;
            }
        }

        return true;
    }
}
