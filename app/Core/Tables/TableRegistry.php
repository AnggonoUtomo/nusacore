<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class TableRegistry
{
    public const USERS = 'system.users';

    public const NOTIFICATIONS = 'account.notifications';

    public const PERMISSIONS = ['system.notifications.export', 'system.notifications.bulk_read'];

    public function definition(string $tableId, User $actor): TableDefinition
    {
        if ($tableId === self::USERS) {
            Gate::forUser($actor)->authorize('viewAny', User::class);

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Pengguna', 'sortable' => true, 'required' => true],
                ['key' => 'email', 'label' => 'Surel', 'sortable' => true],
                ['key' => 'is_active', 'label' => 'Status', 'sortable' => true],
                ['key' => 'created_at', 'label' => 'Dibuat', 'sortable' => true],
            ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua pengguna', 'active' => 'Aktif', 'inactive' => 'Nonaktif', 'deleted' => 'Terhapus']]]);
        }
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

    public function indexRoute(string $tableId): string
    {
        return match ($tableId) {
            self::NOTIFICATIONS => 'notifications.index', self::USERS => 'users.index', default => abort(404)
        };
    }

    public function subject(string $tableId): string
    {
        return match ($tableId) {
            self::NOTIFICATIONS => DatabaseNotification::class, self::USERS => User::class, default => abort(404)
        };
    }
}
