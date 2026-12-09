<?php

use App\Modules\System\Identity\Http\Web\TokenController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware(['web', 'guest:web'])->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::middleware(['web', 'auth:web'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::middleware('throttle:identity-web-tokens')->group(function (): void {
        Route::get('/account/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::post('/account/tokens', [TokenController::class, 'store'])->name('tokens.store');
        Route::delete('/account/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    });
});
