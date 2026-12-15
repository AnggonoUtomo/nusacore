<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EffectivePermissions
{
    public function for(User $actor, User $target, ?string $module = null): array
    {
        Gate::forUser($actor)->authorize('access.preview', $target);
        $registry = app(PermissionRegistry::class);
        Validator::make(['module' => $module], ['module' => ['nullable', 'string', Rule::in(array_values($registry->definitions()))]], ['*' => 'Modul pratinjau tidak sah.'])->validate();
        $privileged = AccessRules::allowed($actor, 'system.permissions.view');
        $target->unsetRelation('roles')->unsetRelation('permissions');
        $system = AccessRules::system($target);
        $permissions = $target->is_active && ! $target->trashed()
            ? ($system ? Permission::where('guard_name', 'web')->whereIn('name', array_keys($registry->definitions()))->get() : $target->getAllPermissions()->where('guard_name', 'web')) : collect();
        $roles = AccessRules::visibleRoles($actor, $target);
        $items = $permissions->whereIn('name', array_keys($registry->definitions()))->sortBy('name')->map(function ($permission) use ($registry, $privileged, $target, $roles, $system, $actor) {
            $item = $registry->metadata($permission);
            if ($privileged) {
                $item['reasons'] = $roles->filter(fn ($role) => $role->permissions->contains('id', $permission->id))->pluck('name')->values()->all();
                if ($system && AccessRules::system($actor) && ! in_array(AccessRules::SYSTEM, $item['reasons'], true)) {
                    $item['reasons'][] = AccessRules::SYSTEM;
                }
                if ($target->permissions->contains('id', $permission->id)) {
                    $item['reasons'][] = 'Izin langsung';
                }
            }

            return $item;
        })->filter(fn ($item) => ! $module || $item['module'] === $module)->values()->all();

        return ['user' => ['id' => $target->id, 'name' => $target->name], 'active' => $target->is_active && ! $target->trashed(), 'permissions' => $items,
            ...($privileged ? ['roles' => $roles->pluck('name')->values()->all()] : [])];
    }
}
