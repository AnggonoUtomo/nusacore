<?php

namespace App\Modules\System\AuditLog\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Policies\ActivityTimelinePolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ActivityPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(['name' => ActivityTimelinePolicy::PERMISSION, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
