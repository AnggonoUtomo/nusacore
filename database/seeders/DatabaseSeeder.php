<?php

namespace Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tidak ada akun atau kata sandi bawaan publik.
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->call(IdentityPermissionSeeder::class);
        $this->call(TablePermissionSeeder::class);
        $this->call(ActivityPermissionSeeder::class);
        $this->call(UserManagementPermissionSeeder::class);
        $this->call(AccessControlPermissionSeeder::class);
        $this->call(GlobalSettingsPermissionSeeder::class);
        $this->call(LoginLogPermissionSeeder::class);
        $this->call(AuditLogPermissionSeeder::class);
        $this->call(ImpersonationPermissionSeeder::class);
        $this->call(ModuleHealthPermissionSeeder::class);
    }
}
