<?php

namespace App\Core\ApplicationShell\Application\Actions;

use App\Core\Tables\RecordTableAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BulkReadNotifications
{
    public function execute(User $actor, array $ids): array
    {
        Gate::forUser($actor)->authorize('bulkRead', DatabaseNotification::class);
        $results = [];
        foreach ($ids as $id) {
            try {
                $results[] = DB::transaction(function () use ($actor, $id): array {
                    Gate::forUser($actor)->authorize('bulkRead', DatabaseNotification::class);
                    $notification = $actor->notifications()->whereKey($id)->lockForUpdate()->first();
                    if (! $notification) {
                        return ['id' => $id, 'status' => 'failed', 'message' => 'Notifikasi tidak tersedia atau tidak dapat diakses.'];
                    }
                    Gate::forUser($actor)->authorize('markRead', $notification);
                    if ($notification->read_at) {
                        return ['id' => $id, 'status' => 'unchanged', 'message' => 'Sudah dibaca.'];
                    }
                    $notification->markAsRead();
                    app(RecordTableAudit::class)->execute($actor, 'notifications.marked_read', 'notification', $id, ['read' => true]);

                    return ['id' => $id, 'status' => 'success', 'message' => 'Ditandai dibaca.'];
                });
            } catch (AuthorizationException) {
                $results[] = ['id' => $id, 'status' => 'failed', 'message' => 'Izin tindakan tidak lagi tersedia.'];
            }
        }

        return ['results' => $results];
    }
}
