<?php

namespace App\Core\ApplicationShell\Notifications;

use Illuminate\Notifications\Notification;

class WorkspaceNotice extends Notification
{
    public function __construct(private string $title, private string $message, private string $category = 'info') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => mb_substr($this->title, 0, 160), 'message' => mb_substr($this->message, 0, 500),
            'category' => in_array($this->category, ['info', 'success', 'warning'], true) ? $this->category : 'info'];
    }
}
