<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class AccessData
{
    public function version(Role $role): string
    {
        return hash('sha256', json_encode([$role->id, $role->name, $role->guard_name, (string) $role->updated_at, $role->permissions->pluck('id')->sort()->values()->all()]));
    }

    public function role(Role $role, User $actor): array
    {
        return ['id' => $role->id, 'name' => $role->name, 'guard_name' => $role->guard_name,
            'created_at' => $role->created_at?->utc()->toIso8601String(), 'permissions_count' => $role->permissions->count(),
            'users_count' => $role->users_count ?? $role->users()->count(), 'protected' => AccessRules::protected($role),
            'permission_ids' => $role->permissions->pluck('id')->all(), 'version' => $this->version($role),
            'can' => ['update' => Gate::forUser($actor)->allows('update', $role), 'delete' => Gate::forUser($actor)->allows('delete', $role)]];
    }

    public function permissionOptions(User $actor): array
    {
        return Permission::where('guard_name', 'web')->whereIn('id', app(PermissionRegistry::class)->registeredIds())->orderBy('name')->get()
            ->map(fn (Permission $permission) => [...app(PermissionRegistry::class)->metadata($permission), 'grantable' => $actor->can($permission->name)])->all();
    }

    public function assignmentVersion(User $target): string
    {
        return hash('sha256', json_encode([$target->id, $target->is_active, (string) $target->deleted_at,
            $target->roles->sortBy('id')->map(fn (Role $role) => [$role->id, $this->version($role)])->values()->all()]));
    }

    public function assignment(User $actor, User $target): array
    {
        Gate::forUser($actor)->authorize('access.assignRoles', $target);

        return ['user_id' => $target->id, 'name' => $target->name, 'version' => $this->assignmentVersion($target),
            'role_ids' => AccessRules::visibleRoles($actor, $target)->pluck('id')->all(),
            'options' => AccessRules::visibleQuery($actor)->with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id, 'name' => $role->name, 'protected' => AccessRules::protected($role), 'grantable' => AccessRules::delegable($actor, $role),
            ])->all()];
    }
}
