<?php

namespace App\Core\ApplicationShell\Http;

use App\Core\ApplicationShell\Application\Actions\UpdateUiPreferences;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AuditLog\Application\Queries\OwnActivityTimeline;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ShellController
{
    public function dashboard(Request $request): Response
    {
        Gate::authorize('identity.viewSelf');
        $canViewTokens = Gate::allows('viewAny', PersonalAccessToken::class);

        return Inertia::render('System/Dashboard', ['activity' => fn () => app(OwnActivityTimeline::class)->for($request->user()),
            'summary' => ['active_tokens' => $canViewTokens ? $request->user()->tokens()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count() : null]]);
    }

    public function profile(Request $request): Response
    {
        Gate::authorize('identity.viewSelf');

        return Inertia::render('System/Account/Profile', ['profile' => [...app(UserData::class)->for($request->user(), $request->user(), true), 'roles' => AccessRules::visibleRoles($request->user(), $request->user())->pluck('name'),
            'last_login_at' => $request->user()->last_login_at?->utc()->toIso8601String(), 'created_at' => $request->user()->created_at?->utc()->toIso8601String(),
            'email_verified_at' => $request->user()->email_verified_at?->utc()->toIso8601String()]]);
    }

    public function updatePreferences(Request $request, UpdateUiPreferences $action): RedirectResponse
    {
        $action->execute($request->user(), $request->only('theme', 'accent', 'sidebar_collapsed'));

        return back(303);
    }
}
