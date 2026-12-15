<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->needsEmailVerification() && ! $request->routeIs('verification.*', 'logout')) {
            return to_route('verification.notice');
        }

        return $next($request);
    }
}
