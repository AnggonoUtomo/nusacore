<?php

namespace App\Modules\System\AccessControl\Domain;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AccessRules
{
    public const SYSTEM = 'super-system';

    public const ADMIN = 'super-admin';

    public const RESERVED = [self::SYSTEM, self::ADMIN];

    public const PERMISSIONS = ['system.roles.view', 'system.roles.create', 'system.roles.update', 'system.roles.delete', 'system.roles.assign', 'system.permissions.view'];

    public static function allowed(User $actor, string $permission): bool
    {
        return $actor->is_active && ! $actor->trashed() && $actor->can($permission);
    }

    public static function protected(Role $role): bool
    {
        return in_array($role->name, array_unique([...self::RESERVED, ...config('access-control.protected_roles', [])]), true);
    }

    public static function system(User $actor): bool
    {
        return $actor->is_active && ! $actor->trashed() && $actor->hasRole(self::SYSTEM, 'web');
    }

    public static function hiddenNames(User $actor): array
    {
        return self::system($actor) ? [] : self::RESERVED;
    }

    public static function visibleRoles(User $actor, User $target): Collection
    {
        return $target->roles->where('guard_name', 'web')->whereNotIn('name', self::hiddenNames($actor))->values();
    }

    public static function visibleQuery(User $actor): Builder
    {
        return Role::where('guard_name', 'web')->whereNotIn('name', self::hiddenNames($actor));
    }

    public static function managesAccount(User $actor, User $target): bool
    {
        return self::system($actor) || ! $target->hasAnyRole(self::RESERVED);
    }

    public static function lockAdministrators(): void
    {
        Role::where('guard_name', 'web')->whereIn('name', self::RESERVED)->orderBy('id')->lockForUpdate()->get();
    }

    public static function delegable(User $actor, Role $role): bool
    {
        if ($role->guard_name !== 'web') {
            return false;
        }
        if (self::protected($role)) {
            return self::system($actor);
        }
        $permissions = $role->permissions->pluck('name')->all();

        return ! array_diff($permissions, array_keys(app(PermissionRegistry::class)->definitions()))
            && collect($permissions)->every(fn ($permission) => $actor->can($permission));
    }
}
