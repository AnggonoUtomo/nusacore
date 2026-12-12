<?php

namespace App\Modules\System\GlobalSettings\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\GlobalSettings\Policies\SettingsPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class GlobalSettingsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh pengaturan hanya untuk lingkungan lokal/pengujian.');
        }
        $this->call(GlobalSettingsPermissionSeeder::class);
        $demo = User::where('email', 'demo@nusacore.test')->first();
        if ($demo && $demo->hasRole('pengguna-demo')) {
            Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->firstOrFail()->givePermissionTo(SettingsPolicy::PERMISSIONS);
        }
        foreach (app(SettingsRegistry::class)->definitions() as $key => $d) {
            GlobalSetting::firstOrCreate(['key' => $key], ['group' => $d['group'], 'type' => $d['type'], 'value' => $d['default'], 'is_public' => $d['public'], 'is_editable' => $d['editable']]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
