<?php

namespace App\Modules\System\GlobalSettings\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConnectionTestMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Uji email '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.connection-test');
    }
}
