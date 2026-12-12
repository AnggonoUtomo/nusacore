<?php
// Pemeriksaan render server, bukan penerimaan visual/hidrasi peramban.
require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $exception): void { fwrite(STDERR, 'Pemeriksaan SSR gagal: '.get_class($exception).PHP_EOL); exit(1); });
config(['inertia.ssr.throw_on_error' => true]);
$actor = App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User::where('email', 'demo@nusacore.test')->firstOrFail();
$log = Illuminate\Support\Facades\DB::table('login_logs')->orderByDesc('id')->value('id');
$results = [];
foreach (['index' => '/system/login-logs', 'detail' => '/system/login-logs/'.$log] as $kind => $path) {
    $request = Illuminate\Http\Request::create('http://nusacore.test'.$path, 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
    $request->setUserResolver(fn () => $actor);
    $request->setLaravelSession(app('session.store'));
    app()->instance('request', $request);
    Illuminate\Support\Facades\Auth::guard('web')->setUser($actor);
    $request->setUserResolver(fn () => $actor);
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    Inertia\Inertia::share(app(App\Http\Middleware\HandleInertiaRequests::class)->share($request));
    $controller = app(App\Modules\System\LoginLog\Http\Web\LoginLogController::class);
    $query = app(App\Modules\System\LoginLog\Application\Queries\LoginLogsTable::class);
    $response = $kind === 'index' ? $controller->index($request, $query) : $controller->show($request, $log, $query);
    $page = json_decode($response->toResponse($request)->getContent(), true, flags: JSON_THROW_ON_ERROR);
    $rendered = app(Inertia\Ssr\Gateway::class)->dispatch($page, $request);
    $ok = $rendered && str_contains($rendered->body, $kind === 'index' ? '<table' : 'Peristiwa autentikasi') && str_contains($rendered->body, 'Log Masuk');
    $results[$kind] = ['component' => $page['component'], 'rendered' => $ok, 'body_bytes' => strlen($rendered?->body ?? '')];
    if (! $ok) { throw new RuntimeException('Render server gagal: '.$kind); }
}
echo json_encode(['scope' => 'SSR server; bukan visual/hidrasi', 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
