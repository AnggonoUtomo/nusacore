<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SavedTableViews
{
    public function owned(User $actor, string $tableId, string $id): SavedTableView
    {
        app(TableRegistry::class)->definition($tableId, $actor);

        return SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $tableId)->findOrFail($id);
    }

    public function save(User $actor, string $tableId, array $input, ?string $id = null): SavedTableView
    {
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        $definition = app(TableRegistry::class)->definition($tableId, $actor);
        $settings = app(TableSettings::class)->for($actor, $tableId);
        Validator::make($input, ['definition' => 'required|array'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES)->validate();
        $state = app(TableState::class)->parse($input['definition'], $definition, $settings, $actor);
        unset($state['page']);

        return DB::transaction(function () use ($actor, $tableId, $input, $id, $state): SavedTableView {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $view = $id ? $this->owned($actor, $tableId, $id) : new SavedTableView;
            $values = Validator::make($input, [
                'name' => ['required', 'string', 'max:80', Rule::unique('saved_table_views', 'name')->where('owner_user_id', $actor->id)->where('table_id', $tableId)->ignore($view->id)],
                'is_default' => 'required|boolean',
                'definition' => 'required|array',
            ], [...TableValidation::MESSAGES, 'name.unique' => 'Nama tampilan ini sudah digunakan.', 'name.required' => 'Isi nama tampilan.', 'name.max' => 'Nama tampilan maksimal 80 karakter.'], TableValidation::ATTRIBUTES)->validate();
            $values['name'] = trim($values['name']);
            if ($values['name'] === '') {
                throw ValidationException::withMessages(['name' => 'Isi nama tampilan.']);
            }
            if ($values['is_default']) {
                SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $tableId)->where('is_default', true)->update(['is_default' => false]);
            }
            $view->fill(['owner_user_id' => $actor->id, 'table_id' => $tableId, 'name' => $values['name'],
                'visibility' => 'private', 'is_default' => $values['is_default'], 'definition' => ['version' => 1, ...$state]])->save();

            return $view;
        });
    }
}
