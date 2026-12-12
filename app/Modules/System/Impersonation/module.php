<?php

use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\Impersonation\Providers\ImpersonationServiceProvider;

return ['key' => 'system.impersonation', 'namespace' => 'App\Modules\System\Impersonation', 'name' => 'Impersonasi', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [ImpersonationServiceProvider::class], 'dependencies' => ['system.user-management', 'system.access-control', 'system.audit-log'],
    'routes' => [], 'permissions' => [ImpersonationPolicy::PERMISSION], 'navigation' => [], 'features' => [], 'capabilities' => [], 'health' => []];
