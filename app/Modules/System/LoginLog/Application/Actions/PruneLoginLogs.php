<?php

namespace App\Modules\System\LoginLog\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PruneLoginLogs
{
    public function execute(bool $apply = false): array
    {
        $days = app(SettingsValues::class)->get('logs.login.retention_days');
        $cutoff = now()->utc()->subDays($days)->toIso8601String();
        $old = DB::table('login_logs')->where('occurred_at', '<', $cutoff);
        $eligible = (clone $old)->whereRaw("context->'critical' = 'false'::jsonb");
        $candidates = (clone $eligible)->count();
        $result = ['mode' => $apply ? 'apply' : 'dry-run', 'retention_days' => $days, 'cutoff_utc' => $cutoff,
            'eligible' => $candidates, 'protected' => (clone $old)->count() - $candidates, 'deleted' => 0, 'limit' => 1000];
        if ($apply) {
            $result['deleted'] = DB::transaction(function () use ($eligible, $result): int {
                $ids = (clone $eligible)->orderBy('occurred_at')->orderBy('id')->limit(1000)->lock('FOR UPDATE SKIP LOCKED')->pluck('id');
                if ($ids->isEmpty()) {
                    return 0;
                }
                $deleted = DB::table('login_logs')->whereIn('id', $ids)->delete();
                app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => null, 'effective_actor_id' => null,
                    'impersonation_session_id' => null, 'source' => 'console', 'module' => 'LoginLog', 'event' => 'login_logs.pruned',
                    'subject_type' => 'login_log_retention', 'subject_id' => 'login-logs-retention', 'old_values' => null,
                    'new_values' => json_encode(['deleted' => $deleted, 'retention_days' => $result['retention_days'], 'cutoff_utc' => $result['cutoff_utc']]),
                    'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()]);

                return $deleted;
            });
        }

        return $result;
    }
}
