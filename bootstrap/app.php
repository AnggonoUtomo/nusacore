<?php

use App\Core\Modules\EnsureModuleActive;
use App\Http\Middleware\CoordinateDataRestore;
use App\Http\Middleware\EnsureActiveWebAccount;
use App\Http\Middleware\EnsureEmailVerified;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTokenAbility;
use App\Http\Middleware\SecurityHeaders;
use App\Modules\System\Impersonation\Http\Middleware\ResolveImpersonation;
use App\Modules\System\UserManagement\Domain\UserVersionConflict;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

// mod_php Windows menjalankan permintaan dalam utas yang berbagi lingkungan proses.
// Gunakan $_ENV/$_SERVER per permintaan; CLI dan PHP-FPM tetap seperti semula.
if (PHP_OS_FAMILY === 'Windows' && PHP_SAPI === 'apache2handler') {
    Env::disablePutenv();
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['smtp_password']);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(CoordinateDataRestore::class);
        $middleware->web(append: [EnsureModuleActive::class, AuthenticateSession::class, ResolveImpersonation::class, EnsureActiveWebAccount::class, EnsureEmailVerified::class, HandleInertiaRequests::class]);
        $middleware->api(append: [EnsureModuleActive::class]);
        $middleware->alias(['token.ability' => RequireTokenAbility::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureActiveWebAccount::class);
        $middleware->prependToPriorityList(EnsureActiveWebAccount::class, ResolveImpersonation::class);
        $middleware->prependToPriorityList(ResolveImpersonation::class, AuthenticateSession::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'smtp_password', 'token', 'authorization']);
        $exceptions->report(function (Throwable $exception) {
            if (request()->is('api/*') || request()->routeIs('login*', 'logout', 'tokens.*', 'verification.*', 'dashboard', 'users.*', 'profile.*', 'roles.*', 'permissions.*', 'access.*', 'settings.*', 'login-logs.*', 'audit-logs.*', 'impersonation.*', 'modules.*', 'health.*')) {
                Log::error('Permintaan identitas gagal diproses.', ['exception_type' => get_class($exception)]);

                return false;
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                if ($exception instanceof AuthenticationException || $exception instanceof ValidationException || $exception instanceof HttpResponseException) {
                    return null;
                }
                $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
                if (in_array($status, [403, 404, 419, 429, 500])) {

                    $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

                    return Inertia::render('System/Errors/Http', ['status' => $status, 'homeUrl' => route('home')])->toResponse($request)->setStatusCode($status)->withHeaders([...$headers, 'Cache-Control' => 'private, no-store']);
                }

                return null;
            }
            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof UserVersionConflict => 409,
                $exception instanceof ValidationException => 422,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            [$code, $message] = match ($status) {
                401 => ['unauthenticated', 'Autentikasi token diperlukan.'], 403 => ['forbidden', 'Akses tidak diizinkan.'],
                404 => ['not_found', 'Data tidak ditemukan.'], 422 => ['validation_failed', 'Periksa kembali masukan Anda.'],
                409 => ['conflict', 'Data telah berubah. Muat ulang sebelum menyimpan kembali.'],
                415 => ['unsupported_media_type', 'Gunakan permintaan JSON untuk operasi ini.'],
                429 => ['too_many_requests', 'Terlalu banyak permintaan. Coba kembali sebentar lagi.'],
                405 => ['method_not_allowed', 'Metode permintaan tidak diizinkan.'],
                default => ['server_error', 'Permintaan tidak dapat diproses.'],
            };
            $body = ['message' => $message, 'code' => $code];
            if ($exception instanceof ValidationException) {
                $body['errors'] = $exception->errors();
            }
            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            return response()->json($body, $status, [...$headers, 'Cache-Control' => 'private, no-store']);
        });
    })->create();
