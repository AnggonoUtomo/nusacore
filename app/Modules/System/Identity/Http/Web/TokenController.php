<?php

namespace App\Modules\System\Identity\Http\Web;

use App\Modules\System\Identity\Application\Actions\IssueToken;
use App\Modules\System\Identity\Application\Actions\RevokeToken;
use App\Modules\System\Identity\Application\Queries\ListOwnTokens;
use App\Modules\System\Identity\Domain\TokenCapabilities;
use App\Modules\System\Identity\Http\Resources\TokenResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController
{
    public function index(Request $request, ListOwnTokens $query): Response
    {
        return Inertia::render('System/Account/Tokens', ['tokens' => TokenResource::page($query->execute($request->user(), $request->only('page', 'per_page')), $request),
            'availableAbilities' => TokenCapabilities::allowedFor($request->user()),
            'canCreate' => $request->user()->can('system.tokens.create'), 'canRevoke' => $request->user()->can('system.tokens.revoke')]);
    }

    public function store(Request $request, IssueToken $action): RedirectResponse
    {
        Gate::authorize('viewAny', PersonalAccessToken::class);
        $token = $action->execute($request->user(), $request->only('name', 'abilities', 'expires_at'), 'web');
        Inertia::flash('issuedToken', $token->plainTextToken);

        return redirect()->route('tokens.index');
    }

    public function destroy(Request $request, string $token, RevokeToken $action): RedirectResponse
    {
        $action->execute($request->user(), $token, 'web');
        Inertia::flash('notice', 'Token berhasil dicabut.');

        return redirect()->route('tokens.index');
    }
}
