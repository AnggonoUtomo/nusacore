<?php

return [
    'key' => 'core.application-shell', 'enabled' => true, 'dependencies' => ['system.user-management', 'system.access-control'],
    'features' => [
        'notifications.export' => ['label' => 'Ekspor notifikasi', 'default' => true, 'editable' => true, 'dependencies' => [], 'description' => 'Mengizinkan ekspor notifikasi bagi pengguna yang memiliki izin ekspor.'],
        'security.authorization' => ['label' => 'Pemeriksaan hak akses', 'default' => true, 'editable' => false, 'dependencies' => ['system.access-control'], 'description' => 'Perlindungan inti selalu aktif dan tidak dapat dinonaktifkan.'],
    ],
];
