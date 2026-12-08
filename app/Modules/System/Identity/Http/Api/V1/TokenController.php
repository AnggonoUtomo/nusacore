<?php

namespace App\Modules\System\Identity\Http\Api\V1;

use App\Modules\System\Identity\Application\Actions\IssueToken;
use App\Modules\System\Identity\Application\Actions\RevokeToken;
use App\Modules\System\Identity\Application\Queries\ListOwnTokens;
use App\Modules\System\Identity\Http\Resources\TokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TokenController
{
    public function index(Request $request, ListOwnTokens $query): JsonResponse
    {
        return response()->json(TokenResource::page($query->execute($request->user(), $request->only('page', 'per_page')), $request));
    }

    public function store(Request $request, IssueToken $action): JsonResponse
    {
        $token = $action->execute($request->user(), $request->only('name', 'abilities', 'expires_at'), 'api', $request->user()->currentAccessToken());

        return response()->json(['data' => ['token' => $token->plainTextToken, 'token_type' => 'Bearer',
            'metadata' => (new TokenResource($token->accessToken))->resolve($request)]], 201);
    }

    public function destroy(Request $request, string $token, RevokeToken $action): Response
    {
        $action->execute($request->user(), $token, 'api');

        return response()->noContent();
    }
}
