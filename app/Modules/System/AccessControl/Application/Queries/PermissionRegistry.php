<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Core\Tables\TableRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;

class PermissionRegistry
{
    private ?array $definitions = null;

    public function definitions(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }
        $result = [];
        foreach (['UserManagement', 'AccessControl', 'LoginLog', 'AuditLog', 'Identity', 'GlobalSettings', 'Impersonation'] as $name) {
            $manifest = require app_path('Modules/System/'.$name.'/module.php');
            if ($manifest['enabled']) {
                foreach ($manifest['permissions'] as $permission) {
                    $result[$permission] = $manifest['key'];
                }
            }
        }
        foreach (TableRegistry::PERMISSIONS as $permission) {
            $result[$permission] = 'core.application-shell';
        }
        ksort($result);

        return $this->definitions = $result;
    }

    public function metadata(Permission $permission): array
    {
        $parts = explode('.', $permission->name);
        $action = array_pop($parts);
        $resource = implode('.', $parts);
        $labels = ['view_sensitive' => 'Lihat rincian sensitif', 'view' => 'Lihat', 'create' => 'Buat', 'update' => 'Ubah', 'delete' => 'Hapus', 'restore' => 'Pulihkan', 'assign' => 'Tetapkan peran',
            'export' => 'Ekspor', 'bulk_update' => 'Ubah massal', 'bulk_read' => 'Tandai dibaca massal', 'revoke' => 'Cabut'];
        $resources = ['system.login_logs' => 'Log Masuk', 'system.settings' => 'Pengaturan Global', 'system.features' => 'Penanda fitur', 'system.users' => 'Pengguna', 'system.roles' => 'Peran', 'system.permissions' => 'Izin', 'system.tokens' => 'Token API', 'system.audit' => 'Log audit', 'system.notifications' => 'Notifikasi'];

        return ['id' => $permission->id, 'name' => $permission->name, 'label' => $labels[$action] ?? $action,
            'group' => $resources[$resource] ?? $resource, 'module' => $this->definitions()[$permission->name] ?? null,
            'registered' => isset($this->definitions()[$permission->name])];
    }

    public function registeredIds(): array
    {
        return Permission::where('guard_name', 'web')->whereIn('name', array_keys($this->definitions()))->pluck('id')->all();
    }
}
