<?php

namespace App\Core\ApplicationShell\Application\Actions;

use App\Core\ApplicationShell\Domain\UiPreferences;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateUiPreferences
{
    public function execute(User $actor, array $input): void
    {
        Gate::forUser($actor)->authorize('shell.updatePreferences');
        $validated = Validator::make($input, [
            'theme' => ['sometimes', 'required', Rule::in(['light', 'dark'])],
            'accent' => ['sometimes', 'required', Rule::in(array_keys(UiPreferences::ACCENTS))],
            'sidebar_collapsed' => ['sometimes', 'required', 'boolean'],
        ], ['required' => 'Pilihan tampilan wajib diisi.', 'in' => 'Pilihan tampilan tidak diizinkan.', 'boolean' => 'Keadaan bilah samping tidak sah.'])->validate();
        if (! $validated) {
            throw ValidationException::withMessages(['preferences' => 'Pilih sedikitnya satu pengaturan tampilan.']);
        }
        DB::transaction(function () use ($actor, $validated): void {
            $locked = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($locked)->authorize('shell.updatePreferences');
            $preference = UserPreference::firstOrNew(['user_id' => $locked->id]);
            if (! $preference->exists) {
                $settings = app(SettingsValues::class);
                $preference->fill([...UiPreferences::DEFAULTS, 'theme' => $settings->get('ui.theme'), 'accent' => $settings->get('ui.accent')]);
            }
            $preference->fill($validated)->save();
        });
    }
}
