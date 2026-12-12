<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Cache pengujian tersendiri; cache rute dan basis data runtime tidak diubah.
$root = dirname(__DIR__, 4);
$relative = 'storage/framework/testing/task026-routes.php';
$path = $root.'/'.$relative;
if (file_exists($path)) {
    fwrite(STDERR, "Artefak pengujian sudah ada; tidak ditimpa.\n");
    exit(1);
}
$_ENV['APP_ROUTES_CACHE'] = $_SERVER['APP_ROUTES_CACHE'] = $relative;
putenv('APP_ROUTES_CACHE='.$relative);
require $root.'/vendor/autoload.php';
$status = 0;
try {
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (Artisan::call('route:cache') !== 0 || ! is_file($path)) {
        throw new RuntimeException('Cache terisolasi belum terbentuk.');
    }
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $routes = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'api/'));
    if ($routes->count() !== 20 || ! Route::has('api.v1.permissions.effective') || ! Route::has('api.v1.health.show')) {
        throw new RuntimeException('Kontrak rute setelah cache tidak cocok.');
    }
    echo "Cache rute terisolasi: 20 operasi API tetap tersedia pada aplikasi baru.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Pemeriksaan gagal: '.get_class($exception).' '.basename($exception->getFile()).':'.$exception->getLine()."\n");
    $status = 1;
} finally {
    if (is_file($path)) {
        unlink($path);
    }
}
exit($status);
