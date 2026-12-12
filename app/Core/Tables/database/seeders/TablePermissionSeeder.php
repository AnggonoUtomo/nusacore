<?php

namespace App\Core\Tables\Database\Seeders;

use App\Core\Tables\TableRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class TablePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TableRegistry::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
