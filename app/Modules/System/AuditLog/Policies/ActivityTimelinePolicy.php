<?php

namespace App\Modules\System\AuditLog\Policies;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ActivityTimelinePolicy
{
    public const PERMISSION = 'system.audit.view';

    public function view(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && $actor->can(self::PERMISSION);
    }
}
