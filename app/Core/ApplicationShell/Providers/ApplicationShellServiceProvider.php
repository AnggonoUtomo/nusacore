<?php

namespace App\Core\ApplicationShell\Providers;

use App\Core\ApplicationShell\Infrastructure\UlidDatabaseChannel;
use App\Core\ApplicationShell\Policies\NotificationPolicy;
use App\Core\Tables\PruneTableExports;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class ApplicationShellServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DatabaseChannel::class, UlidDatabaseChannel::class);
    }

    public function boot(): void
    {
        DevCommands::artisan('queue:listen database --queue=default,table-exports --tries=1 --timeout=60', 'queue');
        $this->commands([PruneTableExports::class]);
        Gate::define('shell.updatePreferences', fn (User $user) => $user->is_active && ! $user->trashed());
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);
        RateLimiter::for('application-shell', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?? $request->ip()));
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
