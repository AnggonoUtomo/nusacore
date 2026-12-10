<?php

use App\Modules\System\UserManagement\Policies\UserPolicy;
use App\Modules\System\UserManagement\Providers\UserManagementServiceProvider;

return [
    'key' => 'system.user-management',
    'namespace' => 'App\Modules\System\UserManagement',
    'name' => 'Manajemen Pengguna',
    'version' => '1.0.0',
    'enabled' => true,
    'providers' => [UserManagementServiceProvider::class],
    'dependencies' => [],
    'routes' => [],
    'permissions' => UserPolicy::PERMISSIONS,
    'navigation' => [],
    'capabilities' => [],
    'features' => [],
    'health' => [],
];
