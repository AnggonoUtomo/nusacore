<?php

namespace App\Core\ApplicationShell\Application\Actions;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class MarkNotificationsRead
{
    public function execute(User $actor, ?string $notificationId = null): void
    {
        Gate::forUser($actor)->authorize('viewAny', DatabaseNotification::class);
        if ($notificationId === null) {
            $actor->unreadNotifications()->update(['read_at' => now(), 'updated_at' => now()]);

            return;
        }
        $notification = $actor->notifications()->whereKey($notificationId)->firstOrFail();
        Gate::forUser($actor)->authorize('markRead', $notification);
        $actor->unreadNotifications()->whereKey($notificationId)->update(['read_at' => now(), 'updated_at' => now()]);
    }
}
