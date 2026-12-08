<?php

use App\Modules\System\Identity\Http\Web\SessionController;
use App\Modules\System\Identity\Http\Web\TokenController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['web', 'guest:web'])->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});
Route::middleware(['web', 'auth:web'])->group(function (): void {
    Route::get('/dashboard', fn () => Inertia::render('Dashboard'))->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::middleware('throttle:identity-web-tokens')->group(function (): void {
        Route::get('/account/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::post('/account/tokens', [TokenController::class, 'store'])->name('tokens.store');
        Route::delete('/account/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    });
});
