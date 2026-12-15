<?php

use App\Modules\System\Identity\Http\Web\EmailVerificationController;
use App\Modules\System\Identity\Http\Web\PasswordController;
use App\Modules\System\Identity\Http\Web\TokenController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware(['web', 'guest:web'])->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::middleware(['web', 'auth:web'])->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:1,1')->name('verification.send');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->whereUlid('id')->name('verification.verify');
    Route::patch('/account/password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('profile.password.update');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::middleware('throttle:identity-web-tokens')->group(function (): void {
        Route::get('/account/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::post('/account/tokens', [TokenController::class, 'store'])->name('tokens.store');
        Route::delete('/account/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    });
});
