<?php

namespace App\Modules\System\SystemHealth\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class HealthPolicy
{
    public function viewAny(User $user): bool
    {
        return ! app(ImpersonationContext::class)->session && $user->is_active && ! $user->trashed()
            && app(ModuleAvailability::class)->active('system.system-health') && $user->can('system.health.view');
    }
}
