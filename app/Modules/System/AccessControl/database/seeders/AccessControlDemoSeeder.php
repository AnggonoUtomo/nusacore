<?php

namespace App\Modules\System\AccessControl\Database\Seeders;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AccessControlDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh akses hanya untuk lingkungan lokal/pengujian.');
        }
        $this->call(AccessControlPermissionSeeder::class);
        $demo = User::where('email', 'demo@nusacore.test')->first();
        if ($demo && $demo->hasRole('pengguna-demo')) {
            Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->firstOrFail()->givePermissionTo(AccessRules::PERMISSIONS);
        }
        foreach (['Pembaca pengguna' => ['system.users.view'], 'Operator akun' => ['system.users.view', 'system.users.create', 'system.users.update']] as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo($permissions);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
