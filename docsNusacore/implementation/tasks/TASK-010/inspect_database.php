<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$result = [];
foreach (['nusacore', 'nusacore_testing'] as $database) {
    config(['database.connections.pgsql.database' => $database]);
    DB::purge('pgsql');
    if (DB::selectOne('select current_database() as name')->name !== $database) {
        throw new RuntimeException('Target pemeriksaan tidak sesuai.');
    }
    $row = [];
    foreach (['migrations', 'users', 'roles', 'permissions', 'user_preferences', 'notifications', 'saved_table_views', 'audit_logs', 'login_logs', 'personal_access_tokens', 'media', 'jobs', 'failed_jobs'] as $table) {
        $row[$table] = DB::table($table)->count();
    }
    $row['unread_notifications'] = DB::table('notifications')->whereNull('read_at')->count();
    $row['preferences'] = DB::table('user_preferences')->select('theme', 'accent', 'sidebar_collapsed')->get()->toArray();
    $row['browser_fixtures_remaining'] = DB::table('notifications')->where('data->demo_key', 'task010-browser-bulk')->count();
    $result[$database] = $row;
}
file_put_contents(__DIR__.'/DATABASE_AFTER.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Snapshot akhir hanya memuat jumlah dan preferensi, tanpa isi log atau kredensial.\n";
