<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\GlobalSettings\Application\ConfiguredMail;
use App\Modules\System\Identity\Mail\AccountActivationMail;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendAccountVerification
{
    public function execute(User $user, string $source = 'web'): bool
    {
        if (! $user->is_active || $user->trashed() || $user->hasVerifiedEmail()) {
            return false;
        }
        $minutes = (int) config('auth.verification.expire', 60);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]);
        try {
            app(ConfiguredMail::class)->send(new AccountActivationMail($url, $minutes), $user->email, $user->name);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verifikasi belum terkirim.', ['exception_type' => get_class($exception)]);
            app(RecordAccountAudit::class)->execute($user, 'identity.verification_delivery_failed', [], $source);

            return false;
        }
        app(RecordAccountAudit::class)->execute($user, 'identity.verification_sent', [], $source);

        return true;
    }
}
