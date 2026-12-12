<?php

namespace App\Modules\System\AuditLog\Database\Seeders;

use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Policies\AuditLogPolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AuditLogPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])->givePermissionTo(AuditLogPolicy::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
