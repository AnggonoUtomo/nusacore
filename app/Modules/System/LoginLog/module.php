<?php

use App\Modules\System\LoginLog\Policies\LoginLogPolicy;
use App\Modules\System\LoginLog\Providers\LoginLogServiceProvider;

return [
    'key' => 'system.login-log', 'namespace' => 'App\Modules\System\LoginLog', 'name' => 'Log Masuk', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [LoginLogServiceProvider::class], 'dependencies' => ['system.user-management'], 'routes' => [], 'permissions' => LoginLogPolicy::PERMISSIONS, 'navigation' => [], 'capabilities' => [], 'features' => ['login_logs.export' => ['label' => 'Ekspor Log Masuk', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor Log Masuk bagi pengguna dengan izin ekspor.']], 'health' => [],
];
