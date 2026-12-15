<?php

namespace App\Modules\System\GlobalSettings\Application\Queries;

use App\Core\Features\FeatureRegistry;
use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class SettingsWorkspace
{
    public function for(): array
    {
        Gate::authorize('viewAny', GlobalSetting::class);
        $values = app(SettingsValues::class);
        $features = app(FeatureRegistry::class);
        $definitions = array_values(app(SettingsRegistry::class)->definitions());
        $enabled = count(array_filter(array_keys($features->definitions()), fn ($key) => $features->enabled($key)));

        return ['definitions' => $definitions, 'values' => $values->all(), 'version' => $values->version(), 'groups' => SettingsRegistry::GROUPS,
            'canUpdateFeatures' => Gate::allows('updateFeatures', GlobalSetting::class), 'canUpdate' => Gate::allows('update', GlobalSetting::class),
            'summary' => ['groups' => count(SettingsRegistry::GROUPS) + (int) Gate::allows('manageBackups', GlobalSetting::class) + (int) Gate::allows('manageEmail', GlobalSetting::class), 'settings' => count($definitions), 'updated_at' => ($updated = GlobalSetting::max('updated_at')) ? Carbon::parse($updated, 'UTC')->utc()->toIso8601String() : null,
                'features_enabled' => $enabled, 'features_disabled' => count($features->definitions()) - $enabled],
            'features' => collect($features->definitions())->map(fn ($d, $key) => ['module' => $d['module'], 'dependencies' => $d['dependencies'], 'enabled' => $features->enabled($key)])->all()];
    }
}
