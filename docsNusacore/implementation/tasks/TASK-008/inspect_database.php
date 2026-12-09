<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Pemeriksaan hanya-baca; tidak mengeluarkan kredensial atau isi log.
require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$result = [];
foreach (['nusacore', 'nusacore_testing'] as $database) {
    config(['database.connections.pgsql.database' => $database]);
    DB::purge('pgsql');
    $connection = DB::connection('pgsql');
    $row = ['database' => $connection->selectOne('select current_database() as name')->name];
    foreach (['migrations', 'users', 'roles', 'permissions', 'user_preferences', 'notifications', 'personal_access_tokens', 'login_logs', 'audit_logs'] as $table) {
        $row[$table] = $connection->table($table)->count();
    }
    $row['media'] = $connection->getSchemaBuilder()->hasTable('media') ? $connection->table('media')->count() : null;
    $row['unread_notifications'] = $connection->table('notifications')->whereNull('read_at')->count();
    $row['preferences'] = $connection->table('user_preferences')->select('theme', 'accent', 'sidebar_collapsed')->get()->toArray();
    $result[$database] = $row;
}
file_put_contents(__DIR__.'/'.(($argv[1] ?? '') === 'before' ? 'DATABASE_BEFORE.json' : 'DATABASE_AFTER.json'), json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Jumlah data dan preferensi aman disimpan dalam artefak pemeriksaan basis data.\n";
