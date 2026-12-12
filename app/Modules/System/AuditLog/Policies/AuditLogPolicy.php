<?php

namespace App\Modules\System\AuditLog\Policies;

use App\Core\Features\FeatureRegistry;
use App\Core\Features\ModuleAvailability;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class AuditLogPolicy
{
    public const PERMISSIONS = ['system.audit.view', 'system.audit.export'];

    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && app(ModuleAvailability::class)->active('system.audit-log') && $actor->can('system.audit.view');
    }

    public function export(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can('system.audit.export') && app(FeatureRegistry::class)->enabled('audit_logs.export');
    }
}
