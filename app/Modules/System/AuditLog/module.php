<?php

use App\Modules\System\AuditLog\Policies\ActivityTimelinePolicy;
use App\Modules\System\AuditLog\Providers\AuditLogServiceProvider;

return [
    'key' => 'system.audit-log', 'namespace' => 'App\Modules\System\AuditLog', 'name' => 'Log Audit', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [AuditLogServiceProvider::class], 'dependencies' => ['system.user-management'], 'routes' => [], 'permissions' => [ActivityTimelinePolicy::PERMISSION], 'navigation' => [], 'capabilities' => [], 'features' => [], 'health' => [],
];
