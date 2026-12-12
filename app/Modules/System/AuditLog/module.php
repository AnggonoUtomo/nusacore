<?php

use App\Modules\System\AuditLog\Policies\AuditLogPolicy;
use App\Modules\System\AuditLog\Providers\AuditLogServiceProvider;

return [
    'key' => 'system.audit-log', 'namespace' => 'App\Modules\System\AuditLog', 'name' => 'Log Audit', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [AuditLogServiceProvider::class], 'dependencies' => ['system.user-management'], 'routes' => ['Routes/api.php'], 'permissions' => AuditLogPolicy::PERMISSIONS, 'navigation' => [['route' => 'audit-logs.index', 'label' => 'Log Audit', 'icon' => 'audit', 'group' => 'Sistem', 'permission' => 'system.audit.view', 'ability' => 'viewAny', 'subject' => 'App\\Modules\\System\\AuditLog\\Infrastructure\\Persistence\\Models\\AuditLog', 'order' => 70]], 'capabilities' => [], 'features' => ['audit_logs.export' => ['label' => 'Ekspor Log Audit', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor Log Audit bagi pengguna dengan izin ekspor.']], 'health' => [],
];
