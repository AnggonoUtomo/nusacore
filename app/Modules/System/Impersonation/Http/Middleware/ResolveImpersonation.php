<?php

namespace App\Modules\System\Impersonation\Http\Middleware;

use App\Modules\System\Impersonation\Application\Actions\EndImpersonation;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ResolveImpersonation
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(ImpersonationContext::class);
        $context->clear();
        $guard = Auth::guard('web');
        $original = $guard->user();
        $id = $request->session()->get(StartImpersonation::MARKER);
        if (! $id) {
            return $next($request);
        }
        $session = is_string($id) ? ImpersonationSession::find($id) : null;
        if (! $session || ! $original || $session->original_actor_id !== $original->id || ! hash_equals($session->client_context['binding'] ?? '', StartImpersonation::binding($request->session()->getId()))) {
            if ($session && hash_equals($session->client_context['binding'] ?? '', StartImpersonation::binding($request->session()->getId()))) {
                app(EndImpersonation::class)->execute($session->id, 'access_revoked');
            }
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Inertia::clearHistory();

            return to_route('login');
        }
        $target = User::withTrashed()->find($session->target_user_id);
        $valid = ! $session->ended_at && $session->expires_at->isFuture() && $session->expires_at->lte($session->started_at->addMinutes(15))
            && in_array($session->client_context['mode'] ?? '', ['read_only', 'controlled_write'], true)
            && $target && app(ImpersonationPolicy::class)->eligible($original, $target);
        $stop = $request->routeIs('impersonation.stop', 'logout');
        if (! $valid || $stop) {
            app(EndImpersonation::class)->execute($session->id, $request->routeIs('logout') ? 'logout' : ($valid ? 'manual' : 'access_revoked'));
            $request->session()->forget(StartImpersonation::MARKER);
            $request->session()->regenerate(true);
            $request->session()->regenerateToken();
            Inertia::clearHistory();
            if ($stop) {
                return $next($request);
            }
            abort_unless($request->isMethodSafe(), 403);

            return to_route('dashboard');
        }
        $context->original = $original;
        $context->target = $target;
        $context->session = $session;
        $guard->setUser($target);
        try {
            abort_if($request->routeIs('tokens.*', 'verification.*', 'users.create', 'users.edit', 'table-exports.*', 'impersonation.*'), 403);
            if (! $request->isMethodSafe()) {
                abort_unless($request->routeIs('notifications.bulk-read') && $context->writableNotifications(), 403);
            }

            return $next($request);
        } finally {
            $guard->setUser($original);
            $context->clear();
        }
    }
}
