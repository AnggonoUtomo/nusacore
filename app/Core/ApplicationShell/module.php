<?php

use App\Core\ApplicationShell\Providers\ApplicationShellServiceProvider;
use App\Core\Tables\TableRegistry;

return [
    'key' => 'core.application-shell', 'name' => 'Kerangka Aplikasi', 'namespace' => 'App\Core\ApplicationShell', 'version' => '1.0.0',
    'enabled' => true, 'dependencies' => ['system.user-management', 'system.access-control', 'system.identity'],
    'providers' => [ApplicationShellServiceProvider::class], 'routes' => [],
    'permissions' => TableRegistry::PERMISSIONS, 'navigation' => [], 'capabilities' => [], 'health' => [],
    'features' => [
        'notifications.export' => ['label' => 'Ekspor notifikasi', 'default' => true, 'editable' => true, 'dependencies' => [], 'description' => 'Mengizinkan ekspor notifikasi bagi pengguna yang memiliki izin ekspor.'],
        'security.authorization' => ['label' => 'Pemeriksaan hak akses', 'default' => true, 'editable' => false, 'dependencies' => ['system.access-control'], 'description' => 'Perlindungan inti selalu aktif dan tidak dapat dinonaktifkan.'],
    ],
];
