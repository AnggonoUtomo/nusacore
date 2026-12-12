<?php

namespace App\Modules\System\GlobalSettings\Application\Queries;

use App\Core\Api\ReadParameters;
use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class ReadSettingsApi
{
    public function execute(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('viewAny', GlobalSetting::class);
        ReadParameters::only($input);
        $allowed = array_keys(array_filter(app(SettingsRegistry::class)->definitions(), fn ($definition) => $definition['public']));

        return array_intersect_key(app(SettingsValues::class)->all(), array_flip($allowed));
    }
}
