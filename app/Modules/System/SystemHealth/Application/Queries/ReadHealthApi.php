<?php

namespace App\Modules\System\SystemHealth\Application\Queries;

use App\Core\Api\ReadParameters;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class ReadHealthApi
{
    public function execute(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('viewAny', SystemDiagnostics::class);
        ReadParameters::only($input);
        $report = app(SystemDiagnostics::class)->snapshot();
        $checks = array_map(fn ($check) => ['key' => $check['key'], 'status' => $check['status']], $report['checks']);
        $counts = array_count_values(array_column($checks, 'status'));
        $summary = ['healthy' => $counts['healthy'] ?? 0, 'warning' => $counts['warning'] ?? 0, 'critical' => $counts['critical'] ?? 0];

        return ['status' => $summary['critical'] ? 'critical' : ($summary['warning'] ? 'warning' : 'healthy'),
            'checked_at' => $report['checked_at'], 'summary' => $summary, 'checks' => $checks];
    }
}
