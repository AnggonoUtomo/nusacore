<?php

namespace App\Core\Tables;

use App\Core\Modules\ModuleCatalog;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Queries\AuditLogsTable;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\Impersonation\Application\Queries\ImpersonationTable;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\LoginLog\Application\Queries\LoginLogsTable;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\ModuleRegistry\Application\Queries\ModulesTable;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class TableRegistry
{
    public const MODULES = 'system.modules';

    public const IMPERSONATIONS = 'system.impersonations';

    public const AUDIT_LOGS = 'system.audit_logs';

    public const LOGIN_LOGS = 'system.login_logs';

    public const USERS = 'system.users';

    public const ROLES = 'system.roles';

    public const ACCESS_PERMISSIONS = 'system.permissions';

    public const NOTIFICATIONS = 'account.notifications';

    public const PERMISSIONS = ['system.notifications.export', 'system.notifications.bulk_read'];

    public function definition(string $tableId, User $actor): TableDefinition
    {
        if ($tableId === self::MODULES) {
            return app(ModulesTable::class)->definition($actor);
        }
        if ($tableId === self::IMPERSONATIONS) {
            return app(ImpersonationTable::class)->definition($actor);
        }
        if ($tableId === self::AUDIT_LOGS) {
            return app(AuditLogsTable::class)->definition($actor);
        }
        if ($tableId === self::LOGIN_LOGS) {
            return app(LoginLogsTable::class)->definition($actor);
        }
        if ($tableId === self::ROLES) {
            Gate::forUser($actor)->authorize('viewAny', Role::class);

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Peran', 'sortable' => true, 'required' => true],
                ['key' => 'permissions_count', 'label' => 'Izin', 'sortable' => false],
                ['key' => 'users_count', 'label' => 'Anggota', 'sortable' => false],
                ['key' => 'created_at', 'label' => 'Dibuat', 'sortable' => true],
            ], [], 'name');
        }
        if ($tableId === self::ACCESS_PERMISSIONS) {
            Gate::forUser($actor)->authorize('system.permissions.view');

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Kunci izin', 'sortable' => true, 'required' => true],
                ['key' => 'group', 'label' => 'Sumber daya', 'sortable' => false],
                ['key' => 'label', 'label' => 'Tindakan', 'sortable' => false],
                ['key' => 'registered', 'label' => 'Registri kode', 'sortable' => false],
            ], [], 'name');
        }
        if ($tableId === self::USERS) {
            Gate::forUser($actor)->authorize('viewAny', User::class);

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Pengguna', 'sortable' => true, 'required' => true],
                ['key' => 'email', 'label' => 'Email', 'sortable' => true],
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
            self::MODULES => 'modules.index', self::IMPERSONATIONS => 'impersonation.index', self::AUDIT_LOGS => 'audit-logs.index', self::LOGIN_LOGS => 'login-logs.index', self::NOTIFICATIONS => 'notifications.index', self::USERS => 'users.index', self::ROLES => 'roles.index', self::ACCESS_PERMISSIONS => 'permissions.index', default => abort(404)
        };
    }

    public function subject(string $tableId): string
    {
        return match ($tableId) {
            self::MODULES => ModuleCatalog::class, self::IMPERSONATIONS => ImpersonationSession::class, self::AUDIT_LOGS => AuditLog::class, self::LOGIN_LOGS => LoginLog::class, self::NOTIFICATIONS => DatabaseNotification::class, self::USERS => User::class, self::ROLES => Role::class, self::ACCESS_PERMISSIONS => Permission::class, default => abort(404)
        };
    }
}
