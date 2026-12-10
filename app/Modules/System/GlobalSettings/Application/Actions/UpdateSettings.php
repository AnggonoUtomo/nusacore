<?php

namespace App\Modules\System\GlobalSettings\Application\Actions;

use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateSettings
{
    public function execute(User $actor, array $input): void
    {
        Gate::forUser($actor)->authorize('viewAny', GlobalSetting::class);
        validator($input, ['group' => 'required|string', 'version' => 'required|string|size:64', 'values' => 'required|array|min:1'], ['*' => 'Masukan pengaturan tidak sah.'])->validate();
        if (array_diff(array_keys($input), ['group', 'version', 'values']) || ! isset(SettingsRegistry::GROUPS[$input['group']])) {
            throw ValidationException::withMessages(['group' => 'Kelompok atau atribut pengaturan tidak dikenal.']);
        }
        $ability = $input['group'] === 'features' ? 'updateFeatures' : 'update';
        Gate::forUser($actor)->authorize($ability, GlobalSetting::class);
        $registry = app(SettingsRegistry::class);
        $definitions = $registry->definitions();
        foreach ($input['values'] as $key => $value) {
            $d = $definitions[$key] ?? null;
            if (! $d || ! $d['editable'] || $d['group'] !== $input['group']) {
                throw ValidationException::withMessages(['values.'.$key => 'Kunci tidak dikenal, tidak dapat disunting, atau berbeda kelompok.']);
            }
        }
        $settings = app(SettingsValues::class);
        try {
            DB::transaction(function () use ($actor, $input, $definitions, $registry, $settings, $ability): void {
                DB::select('SELECT pg_advisory_xact_lock(642016)');
                $locked = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($locked)->authorize($ability, GlobalSetting::class);
                $settings->forget();
                if (! hash_equals($settings->version(), $input['version'])) {
                    throw ValidationException::withMessages(['version' => 'Pengaturan telah berubah. Muat ulang sebelum menyimpan kembali.']);
                }
                $before = $settings->all();
                $values = $registry->validate(array_replace($before, $input['values']));
                $changes = [];
                foreach ($input['values'] as $key => $value) {
                    if ($before[$key] !== $value) {
                        $d = $definitions[$key];
                        GlobalSetting::updateOrCreate(['key' => $key], ['group' => $d['group'], 'type' => $d['type'], 'value' => $value,
                            'is_public' => $d['public'], 'is_editable' => $d['editable'], 'updated_by' => $locked->id]);
                        $changes[$key] = $values[$key];
                    }
                }
                if ($changes) {
                    app(RecordSettingsAudit::class)->execute($locked, array_intersect_key($before, $changes), $changes);
                }
            });
        } finally {
            $settings->forget();
        }
    }
}
