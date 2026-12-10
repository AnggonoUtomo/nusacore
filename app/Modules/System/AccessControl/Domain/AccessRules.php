<?php

namespace App\Modules\System\AccessControl\Domain;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class AccessRules
{
    public const PERMISSIONS = ['system.roles.view', 'system.roles.create', 'system.roles.update', 'system.roles.delete', 'system.roles.assign', 'system.permissions.view'];

    public static function allowed(User $actor, string $permission): bool
    {
        return $actor->is_active && ! $actor->trashed() && $actor->can($permission);
    }

    public static function protected(Role $role): bool
    {
        return in_array($role->name, config('access-control.protected_roles', ['super-admin']), true);
    }

    public static function delegable(User $actor, Role $role): bool
    {
        if ($role->guard_name !== 'web') {
            return false;
        }
        if (self::protected($role)) {
            return $actor->hasRole('super-admin');
        }
        $permissions = $role->permissions->pluck('name')->all();

        return ! array_diff($permissions, array_keys(app(PermissionRegistry::class)->definitions()))
            && ! array_diff($permissions, $actor->getAllPermissions()->pluck('name')->all());
    }
}
