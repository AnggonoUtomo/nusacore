<?php

namespace App\Core\ApplicationShell\Policies;

use App\Core\Features\FeatureRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }

    public function markRead(User $user, DatabaseNotification $notification): bool
    {
        return $this->viewAny($user) && $notification->notifiable_id === $user->id && $notification->notifiable_type === $user->getMorphClass();
    }

    public function bulkRead(User $user): bool
    {
        return $this->viewAny($user) && $user->can('system.notifications.bulk_read');
    }

    public function export(User $user): bool
    {
        return app(FeatureRegistry::class)->enabled('notifications.export') && $this->viewAny($user) && $user->can('system.notifications.export');
    }
}
