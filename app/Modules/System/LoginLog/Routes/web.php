<?php

use App\Modules\System\LoginLog\Http\Web\LoginLogController;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell', 'can:viewAny,'.LoginLog::class])->prefix('system/login-logs')->name('login-logs.')->group(function (): void {
    Route::get('/', [LoginLogController::class, 'index'])->name('index');
    Route::get('/{log}', [LoginLogController::class, 'show'])->whereUlid('log')->name('show');
});
