<?php

namespace App\Modules\System\Identity\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use LogicException;

class IdentityDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Data demo hanya boleh dibuat pada lingkungan lokal atau pengujian.');
        }
        $password = config('identity.demo_password');
        Validator::make(['password' => $password], ['password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()]], ['password.*' => 'Sediakan kata sandi demo privat yang kuat melalui lingkungan lokal.'])->validate();
        DB::transaction(function () use ($password): void {
            $this->call(IdentityPermissionSeeder::class);
            $role = Role::firstOrCreate(['name' => 'pengguna-demo', 'guard_name' => 'web']);
            $existing = User::withTrashed()->where('email', 'demo@nusacore.test')->first();
            if ($existing) {
                if (! $existing->hasRole($role) || $existing->trashed()) {
                    throw new LogicException('Identitas demo sudah digunakan; akun yang ada tidak diubah.');
                }

                return;
            }
            $role->givePermissionTo(['system.tokens.view', 'system.tokens.create', 'system.tokens.revoke']);
            $user = User::create(['name' => 'Raka Pratama', 'email' => 'demo@nusacore.test', 'password' => $password]);
            $user->assignRole($role);
        });
    }
}
