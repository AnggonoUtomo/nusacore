<?php

namespace App\Modules\System\Impersonation\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ImpersonationPolicy
{
    public const PERMISSION = 'system.impersonation.start';

    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && app(ModuleAvailability::class)->active('system.impersonation') && $actor->can(self::PERMISSION);
    }

    public function eligible(User $actor, User $target): bool
    {
        if (! $this->viewAny($actor) || $actor->id === $target->id || ! $target->is_active || $target->trashed() || $target->needsEmailVerification() || $target->hasAnyRole(AccessRules::RESERVED)) {
            return false;
        }
        foreach ($target->getAllPermissions() as $permission) {
            if (! $actor->can($permission->name)) {
                return false;
            }
        }

        return true;
    }
}
