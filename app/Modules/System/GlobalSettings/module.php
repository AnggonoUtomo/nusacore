<?php

use App\Modules\System\GlobalSettings\Policies\SettingsPolicy;
use App\Modules\System\GlobalSettings\Providers\GlobalSettingsServiceProvider;

return [
    'key' => 'system.global-settings', 'namespace' => 'App\Modules\System\GlobalSettings', 'name' => 'Pengaturan Global', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [GlobalSettingsServiceProvider::class], 'dependencies' => ['system.user-management', 'system.access-control', 'system.audit-log'],
    'routes' => ['Routes/api.php'], 'permissions' => SettingsPolicy::PERMISSIONS, 'navigation' => [['route' => 'settings.index', 'label' => 'Pengaturan Global', 'icon' => 'settings', 'group' => 'Sistem', 'permission' => 'system.settings.view', 'ability' => 'viewAny', 'subject' => 'App\\Modules\\System\\GlobalSettings\\Infrastructure\\Persistence\\Models\\GlobalSetting', 'order' => 50]], 'capabilities' => [], 'features' => [], 'health' => [],
];
