<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\Impersonation\Application\Queries\ImpersonationTable;
use App\Modules\System\Impersonation\Http\Web\ImpersonationController;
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
foreach (['index' => '/system/impersonation'] as $kind => $path) {
    $request = Request::create('http://nusacore.test'.$path, 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
    $request->setUserResolver(fn () => $actor);
    $request->setLaravelSession(app('session.store'));
    app()->instance('request', $request);
    Auth::guard('web')->setUser($actor);
    $request->setUserResolver(fn () => $actor);
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    Inertia\Inertia::share(app(HandleInertiaRequests::class)->share($request));
    $controller = app(ImpersonationController::class);
    $query = app(ImpersonationTable::class);
    $response = $controller->index($request, $query);
    $page = json_decode($response->toResponse($request)->getContent(), true, flags: JSON_THROW_ON_ERROR);
    $rendered = app(Gateway::class)->dispatch($page, $request);
    $ok = $rendered && str_contains($rendered->body, '<table') && str_contains($rendered->body, 'Impersonasi') && (bool) preg_match('~<form(?=[^>]*method="post")(?=[^>]*action="http://nusacore\.test/system/impersonation")[^>]*>~', $rendered->body);
    $results[$kind] = ['component' => $page['component'], 'rendered' => $ok, 'body_bytes' => strlen($rendered?->body ?? '')];
    if (! $ok) {
        preg_match_all('~<form[^>]*>~', $rendered?->body ?? '', $forms); echo json_encode(['form_tags' => $forms[0]]).PHP_EOL; throw new RuntimeException('Render server gagal: '.$kind);
    }
}
echo json_encode(['scope' => 'SSR server; bukan visual/hidrasi', 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
