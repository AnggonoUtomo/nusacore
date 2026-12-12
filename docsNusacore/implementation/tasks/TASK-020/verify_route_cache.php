<?php

// Hanya artefak cache pengujian tersendiri; cache rute runtime tidak disentuh.
$root = dirname(__DIR__, 4);
$path = $root.'/storage/framework/testing/task020-routes.php';
if (file_exists($path)) {
    fwrite(STDERR, "Artefak pengujian sudah ada; tidak ditimpa.\n");
    exit(1);
}
$_ENV['APP_ROUTES_CACHE'] = $_SERVER['APP_ROUTES_CACHE'] = 'storage/framework/testing/task020-routes.php';
putenv('APP_ROUTES_CACHE=storage/framework/testing/task020-routes.php');
require $root.'/vendor/autoload.php';
$status = 0;
try {
    $app = require $root.'/bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (\Illuminate\Support\Facades\Artisan::call('route:cache') !== 0 || ! is_file($path)) {
        throw new RuntimeException('Cache terisolasi belum terbentuk.');
    }
    $app = require $root.'/bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    \Illuminate\Support\Facades\Artisan::call('route:list', ['--path' => 'system/modules']);
    $ok = \Illuminate\Support\Facades\Route::has('modules.index') && \Illuminate\Support\Facades\Route::has('health.index');
    if (! $ok) {
        throw new RuntimeException('Rute modul hilang setelah cache.');
    }
    echo "Cache rute terisolasi dan pemuatan aplikasi baru lulus.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Pemeriksaan gagal: '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine()."\n");
    $status = 1;
} finally {
    if (is_file($path)) {
        unlink($path);
    }
}
exit($status);
