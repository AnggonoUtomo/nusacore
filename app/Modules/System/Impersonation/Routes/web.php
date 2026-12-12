<?php

use App\Modules\System\Impersonation\Http\Web\ImpersonationController;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell'])->prefix('system/impersonation')->name('impersonation.')->group(function (): void {
    Route::post('/stop', [ImpersonationController::class, 'stop'])->name('stop');
    Route::middleware('can:viewAny,'.ImpersonationSession::class)->group(function (): void {
        Route::get('/', [ImpersonationController::class, 'index'])->name('index');
        Route::post('/', [ImpersonationController::class, 'store'])->name('store');
    });
});
