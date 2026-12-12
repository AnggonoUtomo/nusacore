<?php

namespace App\Modules\System\ModuleRegistry\Http\Api\V1;

use App\Modules\System\ModuleRegistry\Application\Queries\ReadModulesApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController
{
    public function __invoke(Request $request, ReadModulesApi $read): JsonResponse
    {
        return response()->json($read->execute($request->user(), $request->query()));
    }
}
