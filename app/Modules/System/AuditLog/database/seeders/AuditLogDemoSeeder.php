<?php

namespace App\Modules\System\AuditLog\Database\Seeders;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Policies\AuditLogPolicy;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class AuditLogDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh Log Audit hanya untuk lingkungan lokal/pengujian.');
        }
        $this->call(AuditLogPermissionSeeder::class);
        $demo = User::where('email', 'demo@nusacore.test')->first();
        if ($demo && $demo->hasRole('pengguna-demo')) {
            Role::where('name', 'pengguna-demo')->where('guard_name', 'web')->firstOrFail()->givePermissionTo(AuditLogPolicy::PERMISSIONS);
        }
        GlobalSetting::firstOrCreate(['key' => 'features.audit_logs.export'], ['group' => 'features', 'type' => 'boolean', 'value' => true, 'is_public' => false, 'is_editable' => true]);
        $other = User::where('is_active', true)->when($demo, fn ($q) => $q->where('id', '!=', $demo->id))->orderBy('id')->first();
        foreach (range(0, 11) as $number) {
            $marker = 'TASK-018-v1:'.$number;
            if (DB::table('audit_logs')->where('context->demo', $marker)->exists()) {
                continue;
            }
            [$module, $event, $subject, $after] = [
                ['UserManagement', 'users.updated', 'user', ['is_active' => true]],
                ['AccessControl', 'roles.updated', 'role', []],
                ['GlobalSettings', 'settings.updated', 'global_settings', ['ui.theme' => 'light']],
                ['ApplicationShell', 'tables.exported', 'table_export', ['format' => 'csv', 'row_count' => 12]],
            ][$number % 4];
            // Dua aktor contoh adalah catatan simulasi, tidak membuka sesi impersonasi.
            DB::table('audit_logs')->insert(['id' => (string) Str::ulid(), 'actor_id' => $demo?->id, 'effective_actor_id' => $number % 4 === 0 ? ($other?->id ?? $demo?->id) : $demo?->id,
                'impersonation_session_id' => null, 'source' => 'web', 'module' => $module, 'event' => $event, 'subject_type' => $subject, 'subject_id' => $demo?->id ?? (string) Str::ulid(),
                'old_values' => json_encode($module === 'UserManagement' ? ['is_active' => false] : []), 'new_values' => json_encode($after),
                'context' => json_encode(['critical' => $module !== 'ApplicationShell', 'demo' => $marker]), 'created_at' => now()->subDays($number + 1)->utc()->toIso8601String()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
