<?php

namespace App\Modules\System\AccessControl\Policies;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return AccessRules::allowed($actor, 'system.roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $role->guard_name === 'web' && ! in_array($role->name, AccessRules::hiddenNames($actor), true) && $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return AccessRules::allowed($actor, 'system.roles.create');
    }

    public function update(User $actor, Role $role): bool
    {
        return ! AccessRules::protected($role) && AccessRules::allowed($actor, 'system.roles.update') && AccessRules::delegable($actor, $role);
    }

    public function delete(User $actor, Role $role): bool
    {
        return ! AccessRules::protected($role) && AccessRules::allowed($actor, 'system.roles.delete') && AccessRules::delegable($actor, $role);
    }
}
