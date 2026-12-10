<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class TableRegistry
{
    public const NOTIFICATIONS = 'account.notifications';

    public const PERMISSIONS = ['system.notifications.export', 'system.notifications.bulk_read'];

    public function definition(string $tableId, User $actor): TableDefinition
    {
        abort_unless($tableId === self::NOTIFICATIONS, 404);
        Gate::forUser($actor)->authorize('viewAny', DatabaseNotification::class);

        return new TableDefinition($tableId, [
            ['key' => 'title', 'label' => 'Pemberitahuan', 'sortable' => true, 'required' => true],
            ['key' => 'message', 'label' => 'Pesan', 'sortable' => false],
            ['key' => 'category', 'label' => 'Kategori', 'sortable' => false],
            ['key' => 'read_at', 'label' => 'Status', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Diterima', 'sortable' => true],
        ], [
            ['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca']],
            ['key' => 'category', 'label' => 'Kategori', 'options' => ['all' => 'Semua kategori', 'info' => 'Informasi', 'success' => 'Berhasil', 'warning' => 'Perhatian']],
        ]);
    }
}
