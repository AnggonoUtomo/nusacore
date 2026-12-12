<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AuditLog\Application\Queries\AuditLogsTable;
use App\Modules\System\AuditLog\Http\Web\AuditLogController;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Ssr\Gateway;

// Pemeriksaan render server, bukan penerimaan visual/hidrasi peramban.
require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $exception): void {
    fwrite(STDERR, 'Pemeriksaan SSR gagal: '.get_class($exception).PHP_EOL);
    exit(1);
});
config(['inertia.ssr.throw_on_error' => true]);
$actor = User::where('email', 'demo@nusacore.test')->firstOrFail();

$results = [];
foreach ((in_array('--health', $argv, true) ? ['health' => '/system/health'] : ['modules' => '/system/modules', 'health' => '/system/health']) as $kind => $path) {
    $request = Request::create('http://nusacore.test'.$path, 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
    $request->setUserResolver(fn () => $actor);
    $request->setLaravelSession(app('session.store'));
    app()->instance('request', $request);
    Auth::guard('web')->setUser($actor);
    $request->setUserResolver(fn () => $actor);
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    Inertia\Inertia::share(app(HandleInertiaRequests::class)->share($request));
    $controller = app($kind === 'modules' ? \App\Modules\System\ModuleRegistry\Http\Web\ModuleController::class : \App\Modules\System\SystemHealth\Http\Web\HealthController::class);
    $query = app($kind === 'modules' ? \App\Modules\System\ModuleRegistry\Application\Queries\ModulesTable::class : \App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics::class);
    $response = $kind === 'modules' ? $controller->index($request, $query) : $controller->index($query);
    $page = json_decode($response->toResponse($request)->getContent(), true, flags: JSON_THROW_ON_ERROR);
    $rendered = app(Gateway::class)->dispatch($page, $request);
    $ok = $rendered && str_contains($rendered->body, $kind === 'modules' ? '<table' : 'health-check-grid') && str_contains($rendered->body, $kind === 'modules' ? 'Registri Modul' : 'Kesehatan Sistem');
    $results[$kind] = ['component' => $page['component'], 'rendered' => $ok, 'body_bytes' => strlen($rendered?->body ?? '')];
    if (! $ok) {
        throw new RuntimeException('Render server gagal: '.$kind);
    }
}
echo json_encode(['scope' => 'SSR server; bukan visual/hidrasi', 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
