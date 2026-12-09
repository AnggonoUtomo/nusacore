<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nusacore_testing']);
DB::purge('pgsql');
if (DB::selectOne('select current_database() as name')->name !== 'nusacore_testing' || DB::table('users')->exists()) {
    throw new RuntimeException('Target latihan migrasi harus nusacore_testing tanpa data pengguna.');
}
$options = ['--database' => 'pgsql', '--path' => 'database/migrations/2026_12_09_000007_create_media_table.php', '--force' => true];
$result = ['target' => 'nusacore_testing', 'langkah' => []];
foreach ([['migrate', $options], ['migrate:rollback', $options + ['--step' => 1]], ['migrate', $options]] as [$command, $arguments]) {
    $code = Artisan::call($command, $arguments);
    $result['langkah'][] = ['perintah' => $command, 'exit_code' => $code, 'media_ada' => Schema::hasTable('media')];
    if ($code !== 0) {
        throw new RuntimeException('Latihan migrasi gagal.');
    }
}
$result['kolom'] = DB::select("select column_name, data_type, character_maximum_length from information_schema.columns where table_name = 'media' and column_name in ('id', 'model_id', 'uuid') order by column_name");
$result['hasil'] = 'LULUS';
$result['catatan'] = 'Migrasi pertama telah diterapkan pada lokal yang diizinkan; latihan rollback hanya pada target testing eksplisit, sebelum data uji. Tidak ada rollback/reset lokal.';
file_put_contents(__DIR__.'/MIGRATION_VERIFICATION.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Latihan migrasi, rollback satu langkah dan migrasi ulang testing selesai.\n";
