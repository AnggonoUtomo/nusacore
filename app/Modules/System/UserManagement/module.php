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
    'navigation' => [['route' => 'users.index', 'label' => 'Pengguna', 'icon' => 'users', 'group' => 'Sistem', 'permission' => 'system.users.view', 'ability' => 'viewAny', 'subject' => 'App\\Modules\\System\\UserManagement\\Infrastructure\\Persistence\\Models\\User', 'order' => 10]],
    'capabilities' => [],
    'features' => ['users.export' => ['label' => 'Ekspor pengguna', 'default' => true, 'editable' => true, 'dependencies' => ['system.access-control'], 'description' => 'Mengizinkan ekspor pengguna bagi akun yang memiliki izin melihat dan mengekspor.']],
    'health' => [],
];
