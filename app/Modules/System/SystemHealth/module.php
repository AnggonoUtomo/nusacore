<?php

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\SystemHealth\Providers\SystemHealthServiceProvider;

return [
    'key' => 'system.system-health', 'name' => 'Kesehatan Sistem', 'namespace' => 'App\Modules\System\SystemHealth', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [SystemHealthServiceProvider::class], 'dependencies' => ['core.application-shell'],
    'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => ['system.health.view'],
    'navigation' => [['route' => 'health.index', 'label' => 'Kesehatan Sistem', 'icon' => 'health', 'group' => 'Sistem', 'permission' => 'system.health.view', 'ability' => 'viewAny', 'subject' => SystemDiagnostics::class, 'order' => 110]],
    'features' => [], 'capabilities' => [], 'health' => [],
];
