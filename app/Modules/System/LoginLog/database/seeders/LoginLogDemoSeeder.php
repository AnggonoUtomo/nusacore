<?php

namespace App\Modules\System\LoginLog\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\LoginLog\Application\Actions\RecordLoginOutcome;
use App\Modules\System\LoginLog\Policies\LoginLogPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class LoginLogDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh Log Masuk hanya untuk lingkungan lokal/pengujian.');
        }
        $this->call(LoginLogPermissionSeeder::class);
        $demo = User::where('email', 'demo@nusacore.test')->first();
        if ($demo && $demo->hasRole('pengguna-demo')) {
            Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->firstOrFail()->givePermissionTo(LoginLogPolicy::PERMISSIONS);
        }
        GlobalSetting::firstOrCreate(['key' => 'features.login_logs.export'], ['group' => 'features', 'type' => 'boolean', 'value' => true, 'is_public' => false, 'is_editable' => true]);
        foreach (range(0, 11) as $number) {
            $marker = 'TASK-017-v1:'.$number;
            if (DB::table('login_logs')->where('context->demo', $marker)->exists()) {
                continue;
            }
            $outcome = ['success', 'failure', 'blocked', 'logout'][$number % 4];
            $request = Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '192.0.2.'.($number + 1), 'HTTP_USER_AGENT' => ['Chrome/140', 'Firefox/140', 'Edg/140'][$number % 3]]);
            // Jalur pencatatan nyata, tanpa kredensial atau identitas orang tambahan.
            $id = app(RecordLoginOutcome::class)->execute($outcome, $demo?->email ?? 'contoh@nusacore.test', in_array($outcome, ['success', 'logout'], true) ? $demo?->id : null, $request);
            DB::table('login_logs')->where('id', $id)->update(['occurred_at' => now()->subDays($number + 1)->utc()->toIso8601String(), 'context' => json_encode(['critical' => true, 'demo' => $marker])]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
