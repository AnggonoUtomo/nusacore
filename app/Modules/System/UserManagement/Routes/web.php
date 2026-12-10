<?php

use App\Modules\System\UserManagement\Http\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell'])->group(function (): void {
    Route::patch('/account/profile', [UserController::class, 'profile'])->name('profile.update');
    Route::get('/system/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/system/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/system/users', [UserController::class, 'store'])->name('users.store');
    Route::post('/system/users/bulk-disable', [UserController::class, 'bulkDisable'])->name('users.bulk-disable');
    Route::get('/system/users/{user}/edit', [UserController::class, 'edit'])->whereUlid('user')->name('users.edit');
    Route::get('/system/users/{user}', [UserController::class, 'show'])->whereUlid('user')->name('users.show');
    Route::patch('/system/users/{user}', [UserController::class, 'update'])->whereUlid('user')->name('users.update');
    Route::delete('/system/users/{user}', [UserController::class, 'destroy'])->whereUlid('user')->name('users.destroy');
    Route::post('/system/users/{user}/restore', [UserController::class, 'restore'])->whereUlid('user')->name('users.restore');
    Route::get('/system/users/{user}/avatar/{media}', [UserController::class, 'avatar'])->whereUlid('user')->whereNumber('media')->name('users.avatar');
});
