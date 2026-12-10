<?php

use App\Modules\System\GlobalSettings\Policies\SettingsPolicy;
use App\Modules\System\GlobalSettings\Providers\GlobalSettingsServiceProvider;

return [
    'key' => 'system.global-settings', 'namespace' => 'App\Modules\System\GlobalSettings', 'name' => 'Pengaturan Global', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [GlobalSettingsServiceProvider::class], 'dependencies' => ['system.user-management', 'system.access-control', 'system.audit-log'],
    'routes' => [], 'permissions' => SettingsPolicy::PERMISSIONS, 'navigation' => [], 'capabilities' => [], 'features' => [], 'health' => [],
];
