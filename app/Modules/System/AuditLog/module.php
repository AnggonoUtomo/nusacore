<?php

use App\Modules\System\AuditLog\Policies\AuditLogPolicy;
use App\Modules\System\AuditLog\Providers\AuditLogServiceProvider;

return [
    'key' => 'system.audit-log', 'namespace' => 'App\Modules\System\AuditLog', 'name' => 'Log Audit', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [AuditLogServiceProvider::class], 'dependencies' => ['system.user-management'], 'routes' => [], 'permissions' => AuditLogPolicy::PERMISSIONS, 'navigation' => [], 'capabilities' => [], 'features' => ['audit_logs.export' => ['label' => 'Ekspor Log Audit', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor Log Audit bagi pengguna dengan izin ekspor.']], 'health' => [],
];
