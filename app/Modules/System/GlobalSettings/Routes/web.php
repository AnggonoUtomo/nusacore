<?php

use App\Modules\System\GlobalSettings\Http\Web\BackupController;
use App\Modules\System\GlobalSettings\Http\Web\EmailSettingsController;
use App\Modules\System\GlobalSettings\Http\Web\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell'])->prefix('system/settings')->name('settings.')->group(function (): void {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::put('/', [SettingsController::class, 'update'])->name('update');
    Route::put('/email', [EmailSettingsController::class, 'update'])->name('email.update');
    Route::post('/email/test', [EmailSettingsController::class, 'test'])->middleware('throttle:5,1')->name('email.test');
    Route::middleware('throttle:6,1')->prefix('backups')->name('backups.')->group(function (): void {
        Route::post('/', [BackupController::class, 'create'])->name('create');
        Route::put('/schedule', [BackupController::class, 'schedule'])->name('schedule');
        Route::post('/restore', [BackupController::class, 'restore'])->name('restore');
        Route::post('/import', [BackupController::class, 'import'])->name('import');
        Route::get('/{archive}', [BackupController::class, 'download'])->whereUlid('archive')->name('download');
    });
});
