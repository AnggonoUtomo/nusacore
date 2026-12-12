<?php

namespace App\Modules\System\ModuleRegistry\Http\Web;

use App\Modules\System\ModuleRegistry\Application\Queries\ModulesTable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController
{
    public function index(Request $request, ModulesTable $modules): Response
    {
        return Inertia::render('System/Modules/Index', $modules->for($request));
    }
}
