<?php

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Providers\AccessControlServiceProvider;

return [
    'key' => 'system.access-control',
    'namespace' => 'App\Modules\System\AccessControl',
    'name' => 'Pengendalian Akses',
    'version' => '1.0.0',
    'enabled' => true,
    'providers' => [AccessControlServiceProvider::class],
    'dependencies' => ['system.user-management'],
    'routes' => ['Routes/web.php', 'Routes/api.php'],
    'permissions' => AccessRules::PERMISSIONS,
    'navigation' => [['route' => 'roles.index', 'label' => 'Role & permission', 'icon' => 'shield', 'group' => 'Sistem', 'permission' => 'system.roles.view', 'order' => 20], ['route' => 'permissions.index', 'label' => 'Izin', 'icon' => 'key', 'group' => 'Sistem', 'permission' => 'system.permissions.view', 'order' => 30]],
    'capabilities' => [],
    'features' => [],
    'health' => [],
];
