<?php

namespace App\Core\ApplicationShell\Application\Queries;

use Illuminate\Notifications\DatabaseNotification;

class NotificationData
{
    public static function from(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return ['id' => $notification->id,
            'title' => is_string($data['title'] ?? null) ? mb_substr(strip_tags($data['title']), 0, 160) : 'Pemberitahuan',
            'message' => is_string($data['message'] ?? null) ? mb_substr(strip_tags($data['message']), 0, 500) : 'Ada pembaruan untuk akun Anda.',
            'category' => in_array($data['category'] ?? '', ['info', 'success', 'warning'], true) ? $data['category'] : 'info',
            'created_at' => $notification->created_at->utc()->toIso8601String(), 'read_at' => $notification->read_at?->utc()->toIso8601String()];
    }
}
