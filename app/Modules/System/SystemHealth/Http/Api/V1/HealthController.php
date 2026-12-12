<?php

namespace App\Modules\System\SystemHealth\Http\Api\V1;

use App\Modules\System\SystemHealth\Application\Queries\ReadHealthApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthController
{
    public function __invoke(Request $request, ReadHealthApi $read): JsonResponse
    {
        return response()->json(['data' => $read->execute($request->user(), $request->query())]);
    }
}
