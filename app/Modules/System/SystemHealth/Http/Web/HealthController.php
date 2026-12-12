<?php

namespace App\Modules\System\SystemHealth\Http\Web;

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use Inertia\Inertia;
use Inertia\Response;

class HealthController
{
    public function index(SystemDiagnostics $diagnostics): Response
    {
        return Inertia::render('System/SystemHealth/Index', ['diagnostics' => fn () => $diagnostics->snapshot()]);
    }
}
