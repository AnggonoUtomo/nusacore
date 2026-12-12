<?php

namespace App\Core\Features;

use App\Core\Modules\ModuleCatalog;

class ModuleAvailability
{
    public function manifests(): array
    {
        return app(ModuleCatalog::class)->all();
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
