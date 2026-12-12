<?php

namespace App\Modules\System\AccessControl\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AccessControlPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo(AccessRules::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
