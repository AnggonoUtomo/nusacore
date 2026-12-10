<?php

namespace App\Core\Tables;

use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TableSettings
{
    public function for(User $user, string $tableId): array
    {
        $global = [];
        foreach (array_keys(config('ui.table')) as $key) {
            $global[$key] = app(SettingsValues::class)->get('ui.table.'.$key);
        }
        $global = $this->validate($global);
        $preferences = UserPreference::where('user_id', $user->id)->value('preferences');
        $preferences = is_string($preferences) ? json_decode($preferences, true) : $preferences;
        $overrides = data_get($preferences, 'tables.'.$tableId, []);
        // tableId mengandung titik; dukung juga kunci tabel utuh dalam JSON.
        $overrides = $preferences['tables'][$tableId] ?? $overrides;
        if (! is_array($overrides)) {
            return $global;
        }
        $candidate = array_replace($global, array_intersect_key($overrides, $global));
        try {
            return $this->validate($candidate);
        } catch (ValidationException) {
            return $global;
        }
    }

    public function validate(array $settings): array
    {
        $validated = Validator::make($settings, [
            'search_min_chars' => 'required|integer|min:1|max:10',
            'search_debounce_ms' => 'required|integer|min:100|max:2000',
            'page_size_options' => 'required|array|min:1|max:10',
            'page_size_options.*' => 'required|integer|distinct|min:1|max:100',
            'page_size_default' => ['required', 'integer', Rule::in($settings['page_size_options'] ?? [])],
            'show_total_records' => 'required|boolean',
        ], TableValidation::MESSAGES, TableValidation::ATTRIBUTES)->validate();
        $options = array_map('intval', $validated['page_size_options']);
        sort($options);
        if ($options !== array_map('intval', $validated['page_size_options'])) {
            throw ValidationException::withMessages(['page_size_options' => 'Pilihan ukuran halaman harus terurut.']);
        }

        return [...$validated, 'page_size_options' => $options, 'page_size_default' => (int) $validated['page_size_default'],
            'search_min_chars' => (int) $validated['search_min_chars'], 'search_debounce_ms' => (int) $validated['search_debounce_ms'],
            'show_total_records' => (bool) $validated['show_total_records']];
    }
}
