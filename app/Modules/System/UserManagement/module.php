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
    'features' => ['users.export' => ['label' => 'Ekspor pengguna', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor pengguna bagi akun yang memiliki izin melihat dan mengekspor.']],
    'health' => [],
];
