<?php

namespace App\Modules\System\LoginLog\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\LoginLog\Policies\LoginLogPolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class LoginLogPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo(LoginLogPolicy::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
