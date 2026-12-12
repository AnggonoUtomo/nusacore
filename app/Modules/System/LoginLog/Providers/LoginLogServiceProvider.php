<?php

namespace App\Modules\System\LoginLog\Providers;

use App\Modules\System\LoginLog\Console\PruneLoginLogsCommand;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\LoginLog\Policies\LoginLogPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class LoginLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(LoginLog::class, LoginLogPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->commands([PruneLoginLogsCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Penghapusan nyata runtime memerlukan keputusan operasional tersendiri.
            $schedule->command('nusacore:login-logs-prune --dry-run')->dailyAt('02:20')->withoutOverlapping();
        });
    }
}
