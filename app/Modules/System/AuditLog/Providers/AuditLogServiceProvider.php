<?php

namespace App\Modules\System\AuditLog\Providers;

use App\Modules\System\AuditLog\Console\PruneAuditLogsCommand;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\AuditLog\Policies\ActivityTimelinePolicy;
use App\Modules\System\AuditLog\Policies\AuditLogPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuditLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('audit.viewOwnTimeline', [ActivityTimelinePolicy::class, 'view']);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->commands([PruneAuditLogsCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('nusacore:audit-logs-prune --dry-run')->dailyAt('02:30')->withoutOverlapping();
        });
    }
}
