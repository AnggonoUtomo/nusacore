<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nusacore_testing', 'database.connections.pgsql.url' => null]);
DB::purge('pgsql');
if (DB::connection()->getDatabaseName() !== 'nusacore_testing') {
    throw new RuntimeException('Basis data uji tidak sesuai.');
}
$path = 'database/migrations/2026_12_12_000012_create_impersonation_sessions.php';
foreach (['migrate', 'migrate:rollback', 'migrate'] as $command) {
    $options = ['--path' => $path, '--force' => true];
    if ($command === 'migrate:rollback') {
        $options['--step'] = 1;
    }
    $code = Artisan::call($command, $options);
    echo $command.' exit='.$code."\n".Artisan::output();
    if ($code !== 0) {
        exit($code);
    }
}
echo json_encode(DB::select("SELECT indexname FROM pg_indexes WHERE tablename='impersonation_sessions' ORDER BY indexname"));
