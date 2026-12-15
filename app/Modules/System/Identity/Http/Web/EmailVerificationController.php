<?php

namespace App\Modules\System\Identity\Http\Web;

use App\Modules\System\Identity\Application\Actions\RecordAccountAudit;
use App\Modules\System\Identity\Application\Actions\SendAccountVerification;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController
{
    public function notice(Request $request): Response|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('dashboard');
        }

        return Inertia::render('System/Auth/VerifyEmail', ['verification' => ['email' => $request->user()->email,
            'required' => $request->user()->needsEmailVerification(), 'sent' => (bool) $request->session()->get('verification_sent'),
            'expires_in_minutes' => (int) config('auth.verification.expire', 60)]]);
    }

    public function send(Request $request, SendAccountVerification $send): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('profile.show', [], 303);
        }
        if (! $send->execute($request->user())) {
            throw ValidationException::withMessages(['email' => 'Email belum terkirim. Coba lagi setelah layanan email tersedia atau hubungi administrator.']);
        }

        return to_route('verification.notice', [], 303)->with('verification_sent', true);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->is_active && ! $user->trashed() && hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash')), 403);
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
                event(new Verified($user));
                app(RecordAccountAudit::class)->execute($user, 'identity.email_verified');
            }

            return $user;
        });
        Auth::guard('web')->setUser($user);

        return to_route('dashboard');
    }
}
