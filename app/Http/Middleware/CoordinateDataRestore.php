<?php

namespace App\Http\Middleware;

use App\Core\Support\ApplicationDataLock;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;

class CoordinateDataRestore
{
    public function handle(Request $request, Closure $next): mixed
    {
        $lock = app(ApplicationDataLock::class);
        try {
            $handle = $lock->acquire();
        } catch (RuntimeException) {
            abort(503, 'Pemulihan data masih berlangsung. Coba kembali sebentar lagi.');
        }
        try {
            // Global middleware wraps session persistence as well as module handlers.
            return $next($request);
        } finally {
            $lock->release($handle);
        }
    }
}
