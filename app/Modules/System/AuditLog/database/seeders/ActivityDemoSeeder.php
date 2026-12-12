<?php

namespace App\Modules\System\AuditLog\Database\Seeders;

use App\Modules\System\AuditLog\Policies\ActivityTimelinePolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Izin aktivitas demo hanya boleh diisi pada lingkungan lokal atau pengujian.');
        }
        DB::transaction(function (): void {
            $user = User::where('email', 'demo@nusacore.test')->lockForUpdate()->firstOrFail();
            if (! $user->is_active || ! $user->hasRole('pengguna-demo')) {
                throw new \LogicException('Akun demo tidak sah.');
            }
            $this->call(ActivityPermissionSeeder::class);
            $user->roles()->where('name', 'pengguna-demo')->firstOrFail()->givePermissionTo(ActivityTimelinePolicy::PERMISSION);
        });
    }
}
