<?php

namespace App\Modules\System\GlobalSettings\Providers;

use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Console\ProcessBackupsCommand;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\GlobalSettings\Policies\SettingsPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class GlobalSettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SettingsValues::class);
    }

    public function boot(): void
    {
        $this->commands([ProcessBackupsCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('nusacore:backups')->everyMinute()->withoutOverlapping(60);
        });
        Gate::policy(GlobalSetting::class, SettingsPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
