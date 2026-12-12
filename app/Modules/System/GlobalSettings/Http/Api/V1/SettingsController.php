<?php

namespace App\Modules\System\GlobalSettings\Http\Api\V1;

use App\Modules\System\GlobalSettings\Application\Queries\ReadSettingsApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController
{
    public function __invoke(Request $request, ReadSettingsApi $read): JsonResponse
    {
        return response()->json(['data' => $read->execute($request->user(), $request->query())]);
    }
}
