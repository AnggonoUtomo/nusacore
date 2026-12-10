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
    'routes' => [],
    'permissions' => AccessRules::PERMISSIONS,
    'navigation' => [],
    'capabilities' => [],
    'features' => [],
    'health' => [],
];
