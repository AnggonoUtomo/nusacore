<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class MutateRole
{
    public function execute(User $actor, string $operation, array $input, ?string $id = null): Role
    {
        try {
            return DB::transaction(function () use ($actor, $operation, $input, $id): Role {
                Role::where('name', 'super-admin')->where('guard_name', 'web')->lockForUpdate()->first();
                $actor = User::findOrFail($actor->id);
                $role = $operation === 'create' ? new Role(['guard_name' => 'web']) : Role::where('guard_name', 'web')->lockForUpdate()->findOrFail($id);
                Gate::forUser($actor)->authorize($operation, $operation === 'create' ? Role::class : $role);
                $create = $operation === 'create';
                $delete = $operation === 'delete';
                $allowed = $delete ? ['version', 'confirmation'] : ['name', 'guard_name', 'permission_ids', ...($create ? [] : ['version'])];
                foreach (array_diff(array_keys($input), $allowed) as $key) {
                    throw ValidationException::withMessages([$key => 'Kolom ini tidak boleh diubah.']);
                }
                if (is_string($input['name'] ?? null)) {
                    $input['name'] = trim($input['name']);
                }
                $data = Validator::make($input, $delete ? ['version' => 'required|string|size:64', 'confirmation' => 'required|accepted'] : [
                    'name' => ['required', 'string', 'max:80', Rule::unique('roles')->where('guard_name', 'web')->ignore($role->id), function ($key, $value, $fail) {
                        if (is_string($value) && in_array(mb_strtolower($value), array_map('mb_strtolower', config('access-control.protected_roles')), true)) {
                            $fail('Nama ini dicadangkan untuk peran sistem.');
                        }
                    }], 'guard_name' => 'sometimes|in:web', 'permission_ids' => 'present|array|list|max:500',
                    'permission_ids.*' => ['required', 'ulid', 'distinct', Rule::in(app(PermissionRegistry::class)->registeredIds())],
                    ...($create ? [] : ['version' => 'required|string|size:64']),
                ], ['*' => 'Isian peran tidak sah. Periksa nama, izin dan versi data.'])->validate();
                if (! $create && ! hash_equals(app(AccessData::class)->version($role), $data['version'])) {
                    throw ValidationException::withMessages(['version' => 'Peran telah berubah. Muat ulang sebelum menyimpan.']);
                }
                $before = $create ? [] : ['name' => $role->name, 'permission_ids' => $role->permissions->pluck('id')->sort()->values()->all()];
                if ($delete) {
                    // Termasuk anggota terhapus; jangan menghapus penugasan secara diam-diam.
                    if (DB::table('model_has_roles')->where('role_id', $role->id)->exists()) {
                        throw ValidationException::withMessages(['role' => 'Peran masih digunakan. Cabut penugasannya terlebih dahulu.']);
                    }
                    $role->delete();
                    $after = [];
                } else {
                    $permissions = Permission::whereIn('id', $data['permission_ids'])->get();
                    if (array_diff($permissions->pluck('name')->all(), $actor->getAllPermissions()->pluck('name')->all())) {
                        throw ValidationException::withMessages(['permission_ids' => 'Anda hanya dapat mendelegasikan izin yang Anda miliki.']);
                    }
                    $role->name = $data['name'];
                    $role->save();
                    $role->syncPermissions($permissions);
                    $role->unsetRelation('permissions');
                    $after = ['name' => $role->name, 'permission_ids' => $role->permissions->pluck('id')->sort()->values()->all()];
                    if ($before === $after) {
                        return $role;
                    }
                }
                app(RecordAccessAudit::class)->execute($actor, 'roles.'.['create' => 'created', 'update' => 'updated', 'delete' => 'deleted'][$operation], $role->id, $before, $after);

                return $role;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama peran sudah digunakan pada penjaga autentikasi ini.']);
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
