<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Modules\System\AccessControl\Domain\AccessRules;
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
        $permissions = $target->is_active && ! $target->trashed() ? $target->getAllPermissions()->where('guard_name', 'web') : collect();
        $items = $permissions->whereIn('name', array_keys($registry->definitions()))->sortBy('name')->map(function ($permission) use ($registry, $privileged, $target) {
            $item = $registry->metadata($permission);
            if ($privileged) {
                $item['reasons'] = $target->roles->filter(fn ($role) => $role->permissions->contains('id', $permission->id))->pluck('name')->values()->all();
                if ($target->permissions->contains('id', $permission->id)) {
                    $item['reasons'][] = 'Izin langsung';
                }
            }

            return $item;
        })->filter(fn ($item) => ! $module || $item['module'] === $module)->values()->all();

        return ['user' => ['id' => $target->id, 'name' => $target->name], 'active' => $target->is_active && ! $target->trashed(), 'permissions' => $items,
            ...($privileged ? ['roles' => $target->roles->where('guard_name', 'web')->pluck('name')->values()->all()] : [])];
    }
}
