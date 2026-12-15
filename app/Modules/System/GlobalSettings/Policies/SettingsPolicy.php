<?php

namespace App\Modules\System\GlobalSettings\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class SettingsPolicy
{
    public const PERMISSIONS = ['system.settings.view', 'system.settings.update', 'system.features.update'];

    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && app(ModuleAvailability::class)->active('system.global-settings') && $actor->can('system.settings.view');
    }

    public function updateFeatures(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can('system.features.update');
    }

    public function update(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can('system.settings.update');
    }

    public function manageBackups(User $actor): bool
    {
        // Complete database/media archives include privileged developer accounts.
        return AccessRules::system($actor) && $this->update($actor);
    }

    public function manageEmail(User $actor): bool
    {
        return $this->update($actor) && $actor->hasAnyRole(AccessRules::RESERVED);
    }
}
