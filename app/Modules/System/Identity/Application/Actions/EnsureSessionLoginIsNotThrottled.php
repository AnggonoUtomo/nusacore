<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\Identity\Infrastructure\SessionLoginRateLimiter;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class EnsureSessionLoginIsNotThrottled
{
    public function __construct(private SessionLoginRateLimiter $limiter) {}

    public function handle(Request $request, callable $next): mixed
    {
        if ($this->limiter->tooManyAttempts($request)) {
            event(new Lockout($request));
            $this->limiter->recordBlocked($request);
            throw new TooManyRequestsHttpException($this->limiter->availableIn($request), 'Terlalu banyak percobaan. Tunggu sebentar lalu coba kembali.');
        }

        return $next($request);
    }
}
