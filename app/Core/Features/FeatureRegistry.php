<?php

namespace App\Core\Features;

use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;

class FeatureRegistry
{
    public function definitions(): array
    {
        $definitions = [];
        foreach (app(ModuleAvailability::class)->manifests() as $key => $manifest) {
            foreach ($manifest['features'] as $name => $definition) {
                $definitions[$name] = [...$definition, 'module' => $key];
            }
        }
        ksort($definitions);

        return $definitions;
    }

    public function enabled(string $key): bool
    {
        $feature = $this->definitions()[$key] ?? null;
        if (! $feature || ! app(ModuleAvailability::class)->active($feature['module'])) {
            return false;
        }
        foreach ($feature['dependencies'] as $module) {
            if (! app(ModuleAvailability::class)->active($module)) {
                return false;
            }
        }

        return app(SettingsValues::class)->get('features.'.$key) === true;
    }
}
