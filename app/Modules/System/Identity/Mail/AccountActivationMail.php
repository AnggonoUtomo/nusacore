<?php

namespace App\Modules\System\Identity\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AccountActivationMail extends Mailable
{
    public function __construct(public string $verificationUrl, public int $expiresInMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aktivasi akun '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.account-activation');
    }
}
