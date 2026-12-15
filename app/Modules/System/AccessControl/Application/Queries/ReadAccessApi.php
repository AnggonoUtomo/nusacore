<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Core\Api\PaginatedRead;
use App\Core\Api\ReadParameters;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class ReadAccessApi
{
    private function rolesQuery(User $actor)
    {
        $names = array_keys(app(PermissionRegistry::class)->definitions());

        return AccessRules::visibleQuery($actor)->with(['permissions' => fn ($q) => $q->where('guard_name', 'web')->whereIn('name', $names)->orderBy('name')]);
    }

    private function roleData(Role $role): array
    {
        return ['id' => $role->id, 'name' => $role->name, 'guard_name' => $role->guard_name,
            'created_at' => $role->created_at?->utc()->toIso8601String(), 'permissions_count' => $role->permissions->count()];
    }

    public function roles(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('viewAny', Role::class);
        $state = ReadParameters::page($input, ['name', 'created_at']);
        $query = $this->rolesQuery($actor);
        if ($state['search'] !== '') {
            $query->whereRaw("name ILIKE ? ESCAPE '!'", [ReadParameters::literal($state['search'])]);
        }
        $page = $query->orderBy($state['sort'], $state['direction'])->orderBy('id')
            ->paginate((int) $state['per_page'], ['*'], 'page', (int) $state['page'])->appends($state);

        return PaginatedRead::for($page, fn ($role) => $this->roleData($role));
    }

    public function role(User $actor, string $id, array $input): array
    {
        ReadParameters::only($input);
        $role = $this->rolesQuery($actor)->findOrFail($id);
        Gate::forUser($actor)->authorize('view', $role);

        return [...$this->roleData($role), 'permissions' => $role->permissions->map(fn ($p) => app(PermissionRegistry::class)->metadata($p))->all()];
    }

    public function permissions(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('system.permissions.view');
        $state = ReadParameters::page($input, ['name', 'created_at']);
        $query = Permission::where('guard_name', 'web')->whereIn('name', array_keys(app(PermissionRegistry::class)->definitions()));
        if ($state['search'] !== '') {
            $query->whereRaw("name ILIKE ? ESCAPE '!'", [ReadParameters::literal($state['search'])]);
        }
        $page = $query->orderBy($state['sort'], $state['direction'])->orderBy('id')
            ->paginate((int) $state['per_page'], ['*'], 'page', (int) $state['page'])->appends($state);

        return PaginatedRead::for($page, fn ($p) => app(PermissionRegistry::class)->metadata($p));
    }

    public function effective(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('system.permissions.view');
        $data = ReadParameters::only($input, ['user' => 'sometimes|ulid', 'module' => 'sometimes|string']);
        $target = isset($data['user']) ? User::findOrFail($data['user']) : $actor;
        if ($target->id !== $actor->id) {
            Gate::forUser($actor)->authorize('view', $target);
        }

        return app(EffectivePermissions::class)->for($actor, $target, $data['module'] ?? null);
    }
}
