<?php

namespace App\Modules\System\Impersonation\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ImpersonationDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh impersonasi hanya untuk lokal/pengujian.');
        }
        $this->call(ImpersonationPermissionSeeder::class);
        Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->first()?->givePermissionTo('system.impersonation.start');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        // Jangan membuat sesi keamanan palsu; riwayat muncul dari penerimaan/alur nyata.
    }
}
