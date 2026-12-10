<?php

use App\Core\ApplicationShell\Http\NotificationController;
use App\Core\ApplicationShell\Http\ShellController;
use App\Core\Tables\Http\TableExportController;
use App\Core\Tables\Http\TableViewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell'])->group(function (): void {
    Route::get('/dashboard', [ShellController::class, 'dashboard'])->name('dashboard');
    Route::get('/account/profile', [ShellController::class, 'profile'])->name('profile.show');
    Route::patch('/account/preferences', [ShellController::class, 'updatePreferences'])->name('preferences.update');
    Route::get('/account/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/account/notifications/bulk-read', [NotificationController::class, 'bulkRead'])->name('notifications.bulk-read');
    Route::post('/account/tables/{table}/views', [TableViewController::class, 'store'])->name('table-views.store');
    Route::patch('/account/tables/{table}/views/{view}', [TableViewController::class, 'update'])->whereUlid('view')->name('table-views.update');
    Route::delete('/account/tables/{table}/views/{view}', [TableViewController::class, 'destroy'])->whereUlid('view')->name('table-views.destroy');
    Route::post('/account/tables/{table}/exports', [TableExportController::class, 'store'])->name('table-exports.store');
    Route::get('/account/table-exports/{export}', [TableExportController::class, 'download'])->whereUlid('export')->middleware('signed')->name('table-exports.download');
    Route::post('/account/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/account/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUlid('notification')->name('notifications.read');
});
