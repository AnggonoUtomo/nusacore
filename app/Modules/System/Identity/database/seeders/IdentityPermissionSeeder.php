<?php

namespace App\Modules\System\Identity\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class IdentityPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['view', 'create', 'revoke'] as $action) {
            $permission = Permission::firstOrCreate(['name' => 'system.tokens.'.$action, 'guard_name' => 'web']);
            Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
