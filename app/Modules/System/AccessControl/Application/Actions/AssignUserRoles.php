<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class AssignUserRoles
{
    public function execute(User $actor, string $id, array $input): void
    {
        try {
            DB::transaction(function () use ($actor, $id, $input): void {
                AccessRules::lockAdministrators();
                $target = User::whereKey($id)->lockForUpdate()->firstOrFail();
                $actor = User::findOrFail($actor->id);
                Gate::forUser($actor)->authorize('access.assignRoles', $target);
                $data = Validator::make(['input' => $input], ['input' => 'array:role_ids,mode,version',
                    'input.role_ids' => 'present|array|list|max:100', 'input.role_ids.*' => 'required|ulid|distinct',
                    'input.mode' => 'required|in:add,remove,replace', 'input.version' => 'required|string|size:64',
                ], ['*' => 'Penugasan peran tidak sah. Periksa pilihan dan muat ulang data.'])->validate()['input'];
                if (! hash_equals(app(AccessData::class)->assignmentVersion($target), $data['version'])) {
                    throw ValidationException::withMessages(['version' => 'Penugasan atau izin peran telah berubah. Muat ulang sebelum menyimpan.']);
                }
                $before = $target->roles->pluck('id')->sort()->values()->all();
                $hidden = $target->roles->whereIn('name', AccessRules::hiddenNames($actor))->pluck('id')->all();
                if (Role::whereIn('id', $data['role_ids'])->whereIn('name', AccessRules::hiddenNames($actor))->exists()) {
                    throw ValidationException::withMessages(['role_ids' => 'Pilihan peran tidak tersedia untuk penugasan ini.']);
                }
                $after = match ($data['mode']) {
                    'add' => array_values(array_unique([...$before, ...$data['role_ids']])),
                    'remove' => array_values(array_diff($before, $data['role_ids'])),
                    'replace' => array_values(array_unique([...$data['role_ids'], ...$hidden])),
                };
                sort($after);
                $roles = Role::where('guard_name', 'web')->whereIn('id', array_unique([...$before, ...$data['role_ids']]))->orderBy('id')->lockForUpdate()->get();
                if ($roles->count() !== count(array_unique([...$before, ...$data['role_ids']]))) {
                    throw ValidationException::withMessages(['role_ids' => 'Peran tidak tersedia atau penjaga autentikasinya berbeda.']);
                }
                foreach ($roles as $role) {
                    if (in_array($role->id, array_merge(array_diff($before, $after), array_diff($after, $before)), true) && ! AccessRules::delegable($actor, $role)) {
                        throw ValidationException::withMessages(['role_ids' => 'Anda tidak berwenang mengubah penugasan peran ini.']);
                    }
                }
                foreach ($roles->whereIn('name', AccessRules::RESERVED) as $admin) {
                    if (in_array($admin->id, $before, true) && ! in_array($admin->id, $after, true) && $target->is_active
                        && User::where('is_active', true)->whereHas('roles', fn ($query) => $query->where('roles.id', $admin->id))->count() <= 1) {
                        throw ValidationException::withMessages(['role_ids' => 'Administrator aktif terakhir pada tingkat ini tidak dapat kehilangan perannya.']);
                    }
                }
                if ($before === $after) {
                    return;
                }
                $target->syncRoles($roles->whereIn('id', $after));
                app(RecordAccessAudit::class)->execute($actor, 'roles.assigned', $target->id, ['role_ids' => $before], ['role_ids' => $after]);
            });
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
