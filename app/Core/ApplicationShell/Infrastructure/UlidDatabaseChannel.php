<?php

namespace App\Core\ApplicationShell\Infrastructure;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class UlidDatabaseChannel extends DatabaseChannel
{
    protected function buildPayload($notifiable, Notification $notification): array
    {
        // Satu ID baru per penerima; tidak mengubah pembangkit UUID global Laravel.
        $notification->id = (string) Str::ulid();

        return parent::buildPayload($notifiable, $notification);
    }
}
