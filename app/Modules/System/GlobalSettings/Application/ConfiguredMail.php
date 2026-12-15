<?php

namespace App\Modules\System\GlobalSettings\Application;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class ConfiguredMail
{
    public function send(Mailable $message, string $address, string $name = ''): void
    {
        $settings = app(EmailSettings::class)->configuration();
        $smtp = $settings['mode'] === 'smtp';
        // Rebuild per send so long-lived processes also use the latest saved settings.
        config(['mail.mailers.nusacore' => ['transport' => 'smtp', 'scheme' => $settings['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $settings['host'], 'port' => $settings['port'], 'username' => $smtp ? $settings['username'] : null, 'password' => $smtp ? $settings['password'] : null,
            'auto_tls' => $settings['encryption'] !== 'none', 'require_tls' => $settings['encryption'] === 'tls', 'timeout' => 10]]);
        Mail::purge('nusacore');
        try {
            Mail::mailer('nusacore')->to($address, $name)->send($message->from($settings['from_address'], $settings['from_name']));
        } finally {
            Mail::purge('nusacore');
        }
    }
}
