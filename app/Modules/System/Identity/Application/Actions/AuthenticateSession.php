<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\LoginLog\Application\Actions\RecordLoginOutcome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthenticateSession
{
    public function execute(Request $request): void
    {
        $input = $request->only('email', 'password', 'remember');
        $input['email'] = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        $input = Validator::make($input, ['email' => 'required|string|email|max:255', 'password' => 'required|string|max:1024', 'remember' => 'sometimes|boolean'], [
            'email.*' => 'Masukkan surel yang sah.', 'password.*' => 'Masukkan kata sandi.', 'remember.*' => 'Pilihan ingat saya tidak sah.',
        ])->validate();
        $ipKey = 'login:ip:'.hash_hmac('sha256', $request->ip() ?? '', config('app.key'));
        $key = 'login:identity:'.hash_hmac('sha256', $input['email'].'|'.$request->ip(), config('app.key'));
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            // Batasi juga penulisan log ketika satu sumber terus mengirim permintaan.
            if (! RateLimiter::tooManyAttempts($ipKey.':log', 1)) {
                app(RecordLoginOutcome::class)->execute('blocked', $input['email'], null, $request);
                RateLimiter::hit($ipKey.':log', 60);
            }
            throw new TooManyRequestsHttpException(max(1, RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey)), 'Terlalu banyak percobaan. Tunggu sebentar lalu coba kembali.');
        }
        if (! Auth::guard('web')->attempt(['email' => $input['email'], 'password' => $input['password'], 'is_active' => true], (bool) ($input['remember'] ?? false))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 60);
            throw ValidationException::withMessages(['email' => 'Surel atau kata sandi tidak sesuai.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
    }
}
