<?php

namespace App\Modules\System\Identity\Infrastructure;

use App\Modules\System\LoginLog\Application\Actions\RecordLoginOutcome;
use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter;

class SessionLoginRateLimiter extends LoginRateLimiter
{
    protected function throttleKey(Request $request): string
    {
        return 'login:identity:'.hash_hmac('sha256', $request->input('email').'|'.$request->ip(), config('app.key'));
    }

    private function ipKey(Request $request): string
    {
        return 'login:ip:'.hash_hmac('sha256', $request->ip() ?? '', config('app.key'));
    }

    public function tooManyAttempts(Request $request): bool
    {
        return parent::tooManyAttempts($request) || $this->limiter->tooManyAttempts($this->ipKey($request), 30);
    }

    public function increment(Request $request): void
    {
        parent::increment($request);
        $this->limiter->hit($this->ipKey($request), 60);
    }

    public function availableIn(Request $request): int
    {
        return max(1, parent::availableIn($request), $this->limiter->availableIn($this->ipKey($request)));
    }

    public function recordBlocked(Request $request): void
    {
        $key = $this->ipKey($request).':log';
        if (! $this->limiter->tooManyAttempts($key, 1)) {
            app(RecordLoginOutcome::class)->execute('blocked', $request->input('email'), null, $request);
            $this->limiter->hit($key, 60);
        }
    }
}
