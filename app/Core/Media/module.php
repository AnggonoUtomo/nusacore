<?php

use App\Core\Media\Providers\MediaServiceProvider;

return [
    'key' => 'core.media', 'name' => 'Fondasi Media', 'namespace' => 'App\Core\Media', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [MediaServiceProvider::class], 'dependencies' => ['system.user-management'],
    'routes' => [], 'permissions' => [], 'navigation' => [], 'features' => [], 'capabilities' => [], 'health' => [],
];
