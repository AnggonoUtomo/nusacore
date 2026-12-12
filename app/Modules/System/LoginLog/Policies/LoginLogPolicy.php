<?php

namespace App\Modules\System\LoginLog\Policies;

use App\Core\Features\FeatureRegistry;
use App\Core\Features\ModuleAvailability;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class LoginLogPolicy
{
    public const PERMISSIONS = ['system.login_logs.view', 'system.login_logs.view_sensitive', 'system.login_logs.export'];

    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && app(ModuleAvailability::class)->active('system.login-log') && $actor->can('system.login_logs.view');
    }

    public function viewSensitive(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can('system.login_logs.view_sensitive');
    }

    public function export(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can('system.login_logs.export') && app(FeatureRegistry::class)->enabled('login_logs.export');
    }
}
