<?php

namespace App\Modules\System\Impersonation\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ImpersonationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo(ImpersonationPolicy::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
