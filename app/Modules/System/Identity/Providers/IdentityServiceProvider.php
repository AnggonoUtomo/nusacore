<?php

namespace App\Modules\System\Identity\Providers;

use App\Modules\System\Identity\Infrastructure\ActiveUserProvider;
use App\Modules\System\Identity\Policies\TokenPolicy;
use App\Modules\System\LoginLog\Application\Actions\RecordLoginOutcome;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Auth::provider('active-eloquent', fn ($app, array $config) => new ActiveUserProvider($app['hash'], $config['model']));
        Gate::policy(PersonalAccessToken::class, TokenPolicy::class);
        Gate::define('identity.viewSelf', fn (User $user) => $user->is_active && ! $user->trashed());
        Auth::guard('web')->setRememberDuration(60 * 24 * 14);
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web') {
                $event->user->forceFill(['last_login_at' => now()])->save();
                app(RecordLoginOutcome::class)->execute('success', $event->user->email, $event->user->id, request());
            }
        });
        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->guard === 'web') {
                app(RecordLoginOutcome::class)->execute('failure', $event->credentials['email'] ?? '', $event->user?->id, request());
            }
        });
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'web' && $event->user) {
                app(RecordLoginOutcome::class)->execute('logout', $event->user->email, $event->user->id, request());
            }
        });
        RateLimiter::for('identity-api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('identity-web-tokens', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?? $request->ip()));
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
