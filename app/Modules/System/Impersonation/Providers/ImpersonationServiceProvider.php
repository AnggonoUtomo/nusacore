<?php

namespace App\Modules\System\Impersonation\Providers;

use App\Modules\System\Impersonation\Console\ExpireImpersonation;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ImpersonationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ImpersonationContext::class);
    }

    public function boot(): void
    {
        Gate::policy(ImpersonationSession::class, ImpersonationPolicy::class);
        Gate::before(function ($user, string $ability) {
            $context = app(ImpersonationContext::class);
            if (! $context->session || $user->id !== $context->target?->id) {
                return null;
            }
            if (in_array($ability, ['create', 'update', 'delete', 'restore', 'export', 'bulkUpdate', 'updateProfile', 'updateMedia', 'updateFeatures', 'access.assignRoles'], true)) {
                return false;
            }
            if (in_array($ability, ['markRead', 'bulkRead'], true) && (! request()->routeIs('notifications.bulk-read') || ! $context->writableNotifications())) {
                return false;
            }

            return null;
        });
        // Kunci diperoleh sebelum sesi dibaca, termasuk pada transisi mulai/berhenti.
        Event::listen(RouteMatched::class, function (RouteMatched $event): void {
            if (in_array('web', $event->route->gatherMiddleware(), true)) {
                $event->route->block(60, 10);
            }
        });
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->commands([ExpireImpersonation::class]);
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('nusacore:impersonation-expire')->everyMinute()->withoutOverlapping());
    }
}
