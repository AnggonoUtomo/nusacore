<?php

namespace App\Modules\System\AuditLog\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ActivityTimelinePolicy
{
    public const PERMISSION = 'system.audit.view';

    public function view(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && app(ModuleAvailability::class)->active('system.audit-log') && $actor->can(self::PERMISSION);
    }
}
