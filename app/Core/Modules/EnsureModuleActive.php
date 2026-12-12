<?php

namespace App\Core\Modules;

use App\Core\Features\ModuleAvailability;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleActive
{
    public function handle(Request $request, Closure $next): Response
    {
        // Jalur pemulihan identitas tetap tersedia; middleware sesi/Fortify menutupnya.
        if ($request->routeIs('impersonation.stop', 'logout')) {
            return $next($request);
        }
        $action = $request->route()?->getActionName() ?? '';
        $module = str_starts_with($action, 'App\\Core\\Tables\\') ? 'core.application-shell' : null;
        foreach (app(ModuleCatalog::class)->all() as $key => $manifest) {
            if (str_starts_with($action, $manifest['namespace'].'\\')) {
                $module = $key;
                break;
            }
        }
        if ($module !== null) {
            abort_unless(app(ModuleAvailability::class)->active($module), 403);
        }

        return $next($request);
    }
}
