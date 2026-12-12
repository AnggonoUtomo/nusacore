<?php

use App\Core\Modules\ModuleCatalog;
use App\Modules\System\ModuleRegistry\Providers\ModuleRegistryServiceProvider;

return [
    'key' => 'system.module-registry', 'name' => 'Registri Modul', 'namespace' => 'App\Modules\System\ModuleRegistry', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [ModuleRegistryServiceProvider::class], 'dependencies' => ['core.application-shell'],
    'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => ['system.modules.view'],
    'navigation' => [['route' => 'modules.index', 'label' => 'Registri Modul', 'icon' => 'modules', 'group' => 'Sistem', 'permission' => 'system.modules.view', 'ability' => 'viewAny', 'subject' => ModuleCatalog::class, 'order' => 100]],
    'features' => [], 'capabilities' => [], 'health' => [],
];
