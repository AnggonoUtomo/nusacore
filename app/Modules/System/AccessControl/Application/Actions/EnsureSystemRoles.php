<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;

class EnsureSystemRoles
{
    public function execute(): void
    {
        foreach (AccessRules::RESERVED as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $system = Role::where('name', AccessRules::SYSTEM)->where('guard_name', 'web')->firstOrFail();
        $system->givePermissionTo(app(PermissionRegistry::class)->registeredIds());
    }
}
