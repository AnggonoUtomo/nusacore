<?php

namespace App\Modules\System\GlobalSettings\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Policies\SettingsPolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class GlobalSettingsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo(SettingsPolicy::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
