<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$path = 'database/migrations/2026_12_09_000008_create_saved_table_views.php';
$target = ($argv[1] ?? '') === '--local' ? 'nusacore' : 'nusacore_testing';
if (! $app->environment('local')) {
    throw new RuntimeException('Operasi ini hanya untuk lingkungan lokal yang disetujui.');
}
config(['database.connections.pgsql.database' => $target]);
DB::purge('pgsql');
if (DB::selectOne('select current_database() as name')->name !== $target || ($target === 'nusacore_testing' && DB::table('users')->exists())) {
    throw new RuntimeException('Target basis data tidak memenuhi prasyarat.');
}
$options = ['--database' => 'pgsql', '--path' => $path, '--force' => true];
$steps = $target === 'nusacore_testing' ? [['migrate', $options], ['migrate:rollback', $options + ['--step' => 1]], ['migrate', $options]] : [['migrate', $options]];
$evidence = ['target' => $target, 'langkah' => [], 'queue_connection' => config('queue.default')];
foreach ($steps as [$command, $arguments]) {
    $code = Artisan::call($command, $arguments);
    $evidence['langkah'][] = ['perintah' => $command, 'exit_code' => $code, 'tabel_ada' => Schema::hasTable('saved_table_views')];
    if ($code !== 0) {
        throw new RuntimeException('Migrasi terarah gagal.');
    }
}
$evidence['hasil'] = 'LULUS';
file_put_contents(__DIR__.'/MIGRATION_'.($target === 'nusacore' ? 'LOCAL' : 'TESTING').'.json', json_encode($evidence, JSON_PRETTY_PRINT)."\n");
echo "Migrasi terarah $target selesai tanpa reset.\n";
