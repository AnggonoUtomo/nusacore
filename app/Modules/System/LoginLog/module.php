<?php

use App\Modules\System\LoginLog\Policies\LoginLogPolicy;
use App\Modules\System\LoginLog\Providers\LoginLogServiceProvider;

return [
    'key' => 'system.login-log', 'namespace' => 'App\Modules\System\LoginLog', 'name' => 'Log Masuk', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [LoginLogServiceProvider::class], 'dependencies' => ['system.user-management'], 'routes' => ['Routes/api.php'], 'permissions' => LoginLogPolicy::PERMISSIONS, 'navigation' => [['route' => 'login-logs.index', 'label' => 'Log Masuk', 'icon' => 'login', 'group' => 'Sistem', 'permission' => 'system.login_logs.view', 'ability' => 'viewAny', 'subject' => 'App\\Modules\\System\\LoginLog\\Infrastructure\\Persistence\\Models\\LoginLog', 'order' => 60]], 'capabilities' => [], 'features' => ['login_logs.export' => ['label' => 'Ekspor Log Masuk', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor Log Masuk bagi pengguna dengan izin ekspor.']], 'health' => [],
];
