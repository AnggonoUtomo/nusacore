<?php

namespace App\Modules\System\UserManagement\Database\Seeders;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use App\Modules\System\UserManagement\Policies\UserPolicy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserManagementDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengguna contoh hanya boleh diisi pada lingkungan lokal atau pengujian.');
        }
        DB::transaction(function (): void {
            $user = User::where('email', 'demo@nusacore.test')->lockForUpdate()->firstOrFail();
            if (! $user->is_active || ! $user->hasRole('pengguna-demo')) {
                throw new \LogicException('Akun demo tidak sah.');
            }
            $this->call(UserManagementPermissionSeeder::class);
            $user->roles()->where('name', 'pengguna-demo')->firstOrFail()->givePermissionTo(UserPolicy::PERMISSIONS);
            foreach (['Alya Putri', 'Bima Santoso', 'Citra Lestari', 'Dimas Prakoso', 'Eva Maharani', 'Farhan Hakim', 'Gita Puspita', 'Hendra Wijaya', 'Intan Permata', 'Joko Saputra', 'Kirana Dewi', 'Lukman Arif'] as $index => $name) {
                $email = 'contoh.pengguna.'.($index + 1).'@nusacore.test';
                if (! User::withTrashed()->where('email', $email)->exists()) {
                    (new User)->forceFill(['email' => $email, 'name' => $name, 'password' => bin2hex(random_bytes(24)), 'is_active' => false])->save();
                }
            }
        });
    }
}
