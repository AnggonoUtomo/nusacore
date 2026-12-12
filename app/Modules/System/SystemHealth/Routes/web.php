<?php

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\SystemHealth\Http\Web\HealthController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'throttle:application-shell', 'can:viewAny,'.SystemDiagnostics::class])
    ->get('/system/health', [HealthController::class, 'index'])->name('health.index');
