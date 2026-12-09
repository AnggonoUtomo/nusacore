<?php

use App\Core\ApplicationShell\Http\NotificationController;
use App\Core\ApplicationShell\Http\ShellController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell'])->group(function (): void {
    Route::get('/dashboard', [ShellController::class, 'dashboard'])->name('dashboard');
    Route::get('/account/profile', [ShellController::class, 'profile'])->name('profile.show');
    Route::patch('/account/preferences', [ShellController::class, 'updatePreferences'])->name('preferences.update');
    Route::get('/account/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/account/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/account/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUlid('notification')->name('notifications.read');
});
