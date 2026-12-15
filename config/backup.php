<?php

return [
    // Private, installation-local state survives a database restore.
    'root' => env('BACKUP_ROOT', storage_path('app/private/backups')),
    'postgres_bin' => env('BACKUP_POSTGRES_BIN'),
    'timezone' => env('BACKUP_TIMEZONE', 'Asia/Jakarta'),
    'max_bytes' => 2147483648,
    'max_files' => 100000,
];
