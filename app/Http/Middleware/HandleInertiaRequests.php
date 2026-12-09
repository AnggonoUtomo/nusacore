<?php

namespace App\Http\Middleware;

use App\Core\ApplicationShell\Application\Queries\ShellState;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function handle(Request $request, \Closure $next): Response
    {
        Inertia::encryptHistory($request->isSecure());
        if ($request->routeIs('login') && ! $request->user()) {
            Inertia::clearHistory();
        }

        return parent::handle($request, $next);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'ui' => fn () => app(ShellState::class)->for($request->user()),
            'auth' => fn () => ['user' => $request->user()?->only('id', 'name', 'email'),
                'loginUrl' => route('login'),
                'canManageTokens' => $request->user()?->can('system.tokens.view') ?? false],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
