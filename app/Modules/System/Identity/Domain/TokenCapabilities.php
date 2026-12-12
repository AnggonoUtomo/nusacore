<?php

namespace App\Modules\System\Identity\Domain;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class TokenCapabilities
{
    public const MAX_ABILITIES = 15;

    public const PERMISSIONS = ['profile:read' => null, 'tokens:read' => 'system.tokens.view', 'tokens:create' => 'system.tokens.create', 'tokens:revoke' => 'system.tokens.revoke',
        'profile:write' => null, 'users:read' => 'system.users.view', 'users:create' => 'system.users.create', 'users:update' => 'system.users.update',
        'roles:read' => 'system.roles.view', 'permissions:read' => 'system.permissions.view',
        'settings:read' => 'system.settings.view', 'login-logs:read' => 'system.login_logs.view',
        'audit-logs:read' => 'system.audit.view', 'modules:read' => 'system.modules.view', 'health:read' => 'system.health.view'];

    public static function allowedFor(User $user): array
    {
        return array_keys(array_filter(self::PERMISSIONS, fn (?string $permission) => $permission === null || $user->can($permission)));
    }
}
