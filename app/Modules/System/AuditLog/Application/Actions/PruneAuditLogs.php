<?php

namespace App\Modules\System\AuditLog\Application\Actions;

use App\Modules\System\AuditLog\Application\Queries\AuditLogData;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PruneAuditLogs
{
    public function execute(bool $apply = false): array
    {
        $days = app(SettingsValues::class)->get('logs.audit.retention_days');
        $cutoff = now()->utc()->subDays($days)->toIso8601String();
        $old = DB::table('audit_logs')->where('created_at', '<', $cutoff);
        $eligible = (clone $old)->where('module', 'ApplicationShell')->whereIn('event', AuditLogData::OPERATIONAL)
            ->whereRaw("context->'critical' = 'false'::jsonb")->whereNull('impersonation_session_id')->whereColumn('actor_id', 'effective_actor_id');
        $candidates = (clone $eligible)->count();
        $result = ['mode' => $apply ? 'apply' : 'dry-run', 'retention_days' => $days, 'cutoff_utc' => $cutoff,
            'eligible' => $candidates, 'protected' => (clone $old)->count() - $candidates, 'deleted' => 0, 'limit' => 1000];
        if ($apply) {
            $result['deleted'] = DB::transaction(function () use ($eligible, $result): int {
                $ids = (clone $eligible)->orderBy('created_at')->orderBy('id')->limit(1000)->lock('FOR UPDATE SKIP LOCKED')->pluck('id');
                if ($ids->isEmpty()) {
                    return 0;
                }
                $deleted = DB::table('audit_logs')->whereIn('id', $ids)->delete();
                app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => null, 'effective_actor_id' => null,
                    'impersonation_session_id' => null, 'source' => 'console', 'module' => 'AuditLog', 'event' => 'audit_logs.pruned',
                    'subject_type' => 'audit_log_retention', 'subject_id' => 'audit-logs-retention', 'old_values' => null,
                    'new_values' => json_encode(['deleted' => $deleted, 'retention_days' => $result['retention_days'], 'cutoff_utc' => $result['cutoff_utc']]),
                    'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()]);

                return $deleted;
            });
        }

        return $result;
    }
}
