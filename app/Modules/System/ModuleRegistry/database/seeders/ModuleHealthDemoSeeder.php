<?php

namespace App\Modules\System\ModuleRegistry\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;

class ModuleHealthDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh hanya untuk lokal/pengujian.');
        }
        $this->call(ModuleHealthPermissionSeeder::class);
        Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->first()?->givePermissionTo(['system.modules.view', 'system.health.view']);
        // Tidak membuat bukti kesehatan/cadangan palsu atau akun baru.
    }
}
