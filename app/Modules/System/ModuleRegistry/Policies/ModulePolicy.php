<?php

namespace App\Modules\System\ModuleRegistry\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ModulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->trashed() && app(ModuleAvailability::class)->active('system.module-registry') && $user->can('system.modules.view');
    }
}
