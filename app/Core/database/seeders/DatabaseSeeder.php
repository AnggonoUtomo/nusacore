<?php

namespace Database\Seeders;

use App\Core\Tables\Database\Seeders\TablePermissionSeeder;
use App\Modules\System\AccessControl\Database\Seeders\AccessControlPermissionSeeder;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Database\Seeders\ActivityPermissionSeeder;
use App\Modules\System\AuditLog\Database\Seeders\AuditLogPermissionSeeder;
use App\Modules\System\GlobalSettings\Database\Seeders\GlobalSettingsPermissionSeeder;
use App\Modules\System\Identity\Database\Seeders\IdentityPermissionSeeder;
use App\Modules\System\Impersonation\Database\Seeders\ImpersonationPermissionSeeder;
use App\Modules\System\LoginLog\Database\Seeders\LoginLogPermissionSeeder;
use App\Modules\System\ModuleRegistry\Database\Seeders\ModuleHealthPermissionSeeder;
use App\Modules\System\UserManagement\Database\Seeders\UserManagementPermissionSeeder;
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
