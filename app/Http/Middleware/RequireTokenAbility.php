<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireTokenAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || $user->trashed() || ! $user->currentAccessToken() instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }
        abort_unless($user->tokenCan($ability), 403);
        abort_if($user->needsEmailVerification(), 403);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
