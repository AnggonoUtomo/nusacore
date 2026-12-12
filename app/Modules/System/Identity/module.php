<?php

use App\Modules\System\Identity\Providers\IdentityServiceProvider;

return [
    'key' => 'system.identity', 'namespace' => 'App\Modules\System\Identity', 'name' => 'Identitas', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [IdentityServiceProvider::class], 'dependencies' => ['system.user-management', 'system.access-control', 'system.login-log', 'system.audit-log'],
    'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => ['system.tokens.view', 'system.tokens.create', 'system.tokens.revoke'],
    'navigation' => [['route' => 'tokens.index', 'label' => 'Token API', 'icon' => 'key', 'group' => 'Akun', 'permission' => 'system.tokens.view', 'ability' => 'viewAny', 'subject' => 'Laravel\\Sanctum\\PersonalAccessToken', 'order' => 40]], 'capabilities' => [], 'features' => [], 'health' => [],
];
