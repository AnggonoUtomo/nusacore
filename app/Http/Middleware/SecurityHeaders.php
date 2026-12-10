<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();
        $nonce = Vite::cspNonce();
        $development = '';
        $connections = "'self'";
        if (app()->environment('local') && Vite::isRunningHot()) {
            $url = parse_url(trim(file_get_contents(Vite::hotFile())));
            if (is_array($url) && in_array($url['scheme'] ?? '', ['http', 'https'], true) && in_array($url['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true)) {
                $authority = $url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
                $development = ' '.$url['scheme'].'://'.$authority;
                $connections .= $development.' '.($url['scheme'] === 'https' ? 'wss' : 'ws').'://'.$authority;
            }
        }
        $response = $next($request);
        if (! $request->is('api/*')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-{$nonce}'{$development}; style-src 'self' 'nonce-{$nonce}'{$development}; connect-src {$connections}; img-src 'self' data: blob:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
