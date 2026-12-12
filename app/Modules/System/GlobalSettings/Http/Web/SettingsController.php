<?php

namespace App\Modules\System\GlobalSettings\Http\Web;

use App\Modules\System\GlobalSettings\Application\Actions\UpdateSettings;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController
{
    public function index(): Response
    {
        return Inertia::render('System/Settings/Index', ['settings' => app(SettingsWorkspace::class)->for()]);
    }

    public function update(Request $request, UpdateSettings $action): RedirectResponse
    {
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        unset($input['_token'], $input['_method']);
        $action->execute($request->user(), $input);

        return redirect()->route('settings.index', [], 303);
    }
}
