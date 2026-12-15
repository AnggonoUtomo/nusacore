<?php

namespace App\Modules\System\GlobalSettings\Http\Web;

use App\Modules\System\GlobalSettings\Application\Actions\UpdateSettings;
use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\GlobalSettings\Application\EmailSettings;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsWorkspace;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController
{
    public function index(): Response
    {
        return Inertia::render('System/Settings/Index', ['settings' => app(SettingsWorkspace::class)->for(),
            'backups' => fn () => Gate::allows('manageBackups', GlobalSetting::class) ? app(BackupManager::class)->workspace() : null,
            'email' => fn () => Gate::allows('manageEmail', GlobalSetting::class) ? app(EmailSettings::class)->workspace() : null]);
    }

    public function update(Request $request, UpdateSettings $action): RedirectResponse
    {
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        unset($input['_token'], $input['_method']);
        $action->execute($request->user(), $input);

        return redirect()->route('settings.index', [], 303);
    }
}
