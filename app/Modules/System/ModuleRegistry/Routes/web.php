<?php

use App\Core\Modules\ModuleCatalog;
use App\Modules\System\ModuleRegistry\Http\Web\ModuleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell', 'can:viewAny,'.ModuleCatalog::class])
    ->get('/system/modules', [ModuleController::class, 'index'])->name('modules.index');
