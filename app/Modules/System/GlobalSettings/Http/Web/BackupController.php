<?php

namespace App\Modules\System\GlobalSettings\Http\Web;

use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupFailure;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BackupController
{
    private function run(callable $action): mixed
    {
        Gate::authorize('manageBackups', GlobalSetting::class);
        try {
            $result = $action();
        } catch (BackupFailure $error) {
            throw ValidationException::withMessages(['backup' => $error->getMessage()]);
        }

        return $result ?? redirect()->route('settings.index', ['section' => 'backup'], 303);
    }

    public function create(Request $request, BackupManager $manager): mixed
    {
        return $this->run(function () use ($request, $manager): void {
            $request->validate(['confirmed' => ['required', 'accepted']]);
            $manager->enqueue($request->user(), 'manual');
        });
    }

    public function schedule(Request $request, BackupManager $manager): mixed
    {
        return $this->run(function () use ($request, $manager): void {
            $values = $request->validate(['enabled' => ['required', 'boolean'], 'time' => ['required', 'date_format:H:i']]);
            $manager->saveSchedule($request->user(), $values);
        });
    }

    public function restore(Request $request, BackupManager $manager): mixed
    {
        return $this->run(function () use ($request, $manager): void {
            $values = $request->validate(['archive' => ['required', 'ulid'], 'confirmed' => ['required', 'accepted'],
                'password' => ['required', 'string', 'current_password:web'], 'application' => ['required', 'string', Rule::in([config('app.name')])]]);
            $manager->enqueue($request->user(), 'restore', $values['archive']);
        });
    }

    public function import(Request $request, BackupManager $manager): mixed
    {
        return $this->run(function () use ($request, $manager): void {
            $request->validate(['archive' => ['required', 'file', 'max:2097152']]);
            $manager->import($request->user(), $request->file('archive')->getRealPath());
        });
    }

    public function download(Request $request, string $archive, BackupManager $manager): mixed
    {
        return $this->run(function () use ($request, $archive, $manager) {
            $row = $manager->findArchive($archive);
            $manager->audit($request->user()->id, 'downloaded', ['id' => $row['id']]);

            return response()->download($manager->store->path($row['id'].'.ncb'), 'backup-'.$row['id'].'.ncb', ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        });
    }
}
