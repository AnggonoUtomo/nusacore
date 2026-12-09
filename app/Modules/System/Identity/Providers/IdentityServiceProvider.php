<?php

namespace App\Modules\System\Identity\Providers;

use App\Modules\System\Identity\Application\Actions\EnsureSessionLoginIsNotThrottled;
use App\Modules\System\Identity\Http\Requests\SessionLoginRequest;
use App\Modules\System\Identity\Http\Responses\SessionLoginResponse;
use App\Modules\System\Identity\Http\Responses\SessionLogoutResponse;
use App\Modules\System\Identity\Infrastructure\ActiveUserProvider;
use App\Modules\System\Identity\Infrastructure\SessionLoginRateLimiter;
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
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Fortify\Http\Requests\LoginRequest;
use Laravel\Fortify\LoginRateLimiter;
use Laravel\Passkeys\Passkeys;
use Laravel\Sanctum\PersonalAccessToken;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Modul memiliki rutenya; pemasangan paket tidak membuka fitur tambahan.
        Fortify::ignoreRoutes();
        Passkeys::ignoreRoutes();
        $this->app->register(FortifyServiceProvider::class);
        $this->app->bind(LoginRequest::class, SessionLoginRequest::class);
        $this->app->bind(LoginRateLimiter::class, SessionLoginRateLimiter::class);
        $this->app->singleton(LoginResponse::class, SessionLoginResponse::class);
        $this->app->singleton(LogoutResponse::class, SessionLogoutResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => Inertia::render('Auth/Login'));
        Fortify::authenticateThrough(fn () => array_filter([
            EnsureSessionLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectsIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]));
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
