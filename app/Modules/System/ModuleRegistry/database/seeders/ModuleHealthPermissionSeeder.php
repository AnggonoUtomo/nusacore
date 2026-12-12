<?php

namespace App\Modules\System\ModuleRegistry\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ModuleHealthPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::where('name', 'super-admin')->where('guard_name', 'web')->first()?->givePermissionTo(['system.modules.view', 'system.health.view']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
