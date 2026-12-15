<?php

namespace App\Modules\System\UserManagement\Application\Actions;

use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Application\EmailSettings;
use App\Modules\System\Identity\Application\Actions\SendAccountVerification;
use App\Modules\System\Identity\Domain\PasswordRules;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Domain\UserVersionConflict;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MutateUser
{
    public function execute(User $actor, string $operation, array $input, ?string $id = null, string $source = 'web'): User
    {
        try {
            $result = DB::transaction(function () use ($actor, $operation, $input, $id, $source): User {
                AccessRules::lockAdministrators();
                $actor = User::findOrFail($actor->id);
                $target = $operation === 'create' ? new User : User::withTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize(match ($operation) {
                    'create' => 'create', 'update' => 'update', 'profile' => 'updateProfile', 'delete' => 'delete', 'restore' => 'restore', default => abort(404)
                }, $operation === 'create' ? User::class : $target);
                $data = $this->validate($input, $target, $operation);
                $before = $target->exists ? $target->only('name', 'email', 'is_active', 'deleted_at') : [];
                if ($target->exists && ! hash_equals(app(UserData::class)->version($target), $data['version'])) {
                    throw UserVersionConflict::withMessages(['version' => 'Data telah berubah. Muat ulang sebelum menyimpan kembali.']);
                }
                if (($operation === 'delete' || ($data['is_active'] ?? true) === false || ($data['is_active'] ?? true) === 0 || ($data['is_active'] ?? true) === '0') && $target->exists) {
                    $this->protectAccess($actor, $target);
                }
                if ($operation === 'delete') {
                    $target->delete();
                } elseif ($operation === 'restore') {
                    $target->restore();
                } else {
                    $target->fill(array_intersect_key($data, array_flip(['name', 'email', 'password'])));
                    if (! $target->exists || $target->isDirty('email')) {
                        $target->email_verification_required = (bool) $target->email_verification_required || app(EmailSettings::class)->configuration()['activation_enabled'];
                    }
                    if (isset($data['email']) && $target->isDirty('email')) {
                        $target->email_verified_at = null;
                    }
                    if (array_key_exists('is_active', $data)) {
                        $target->is_active = (bool) $data['is_active'];
                    }
                    if (! $target->exists && ! array_key_exists('is_active', $data)) {
                        $target->is_active = true;
                    }
                    $changed = $target->isDirty();
                    $target->save();
                    if (! empty($data['avatar']) || ! empty($data['remove_avatar'])) {
                        if (! $target->is_active) {
                            throw ValidationException::withMessages(['avatar' => 'Aktifkan akun sebelum mengelola avatar.']);
                        }
                        $old = app(UserData::class)->avatarId($target);
                        $service = app(ManageMediaAttachment::class);
                        if (! empty($data['avatar'])) {
                            try {
                                $old ? $service->replace($actor, $target, $old, $data['avatar']) : $service->attach($actor, $target, $data['avatar']);
                            } catch (ValidationException $exception) {
                                throw ValidationException::withMessages(['avatar' => collect($exception->errors())->flatten()->all()]);
                            }
                            $changed = true;
                        } elseif ($old) {
                            $service->remove($actor, $target, $old);
                            $changed = true;
                        }
                        $target->unsetRelation('media');
                    }
                    if ($operation !== 'create' && ! $changed) {
                        return $target;
                    }
                }
                $after = $target->only('name', 'email', 'is_active', 'deleted_at');
                $changes = array_keys(array_filter($after, fn ($value, $key) => ! array_key_exists($key, $before) || $before[$key] !== $value, ARRAY_FILTER_USE_BOTH));
                if (! empty($data['avatar']) || ! empty($data['remove_avatar'])) {
                    $changes[] = 'avatar';
                }
                app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null,
                    'source' => $source, 'module' => 'UserManagement', 'event' => 'users.'.['create' => 'created', 'update' => 'updated', 'profile' => 'profile_updated', 'delete' => 'deleted', 'restore' => 'restored'][$operation],
                    'subject_type' => 'user', 'subject_id' => $target->id, 'old_values' => json_encode(array_intersect_key($before, array_flip($changes))),
                    'new_values' => json_encode(array_intersect_key($after, array_flip($changes))), 'context' => json_encode(['critical' => true, 'fields' => $changes]), 'created_at' => now()]);

                return $target;
            });
            if ($result->is_active && $result->needsEmailVerification() && ($operation === 'create' || $result->wasChanged(['email', 'is_active']))) {
                app(SendAccountVerification::class)->execute($result, $source);
            }

            return $result;
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah digunakan, termasuk oleh akun yang terhapus.']);
        }
    }

    private function protectAccess(User $actor, User $target): void
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages(['is_active' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.']);
        }
        foreach (AccessRules::RESERVED as $name) {
            if ($target->is_active && ! $target->trashed() && $target->hasRole($name, 'web') && User::where('is_active', true)->whereHas('roles', fn ($query) => $query->where('name', $name)->where('guard_name', 'web'))->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'Administrator aktif terakhir pada tingkat ini tidak dapat dinonaktifkan atau dihapus.']);
            }
        }
    }

    private function validate(array $input, User $target, string $operation): array
    {
        $create = $operation === 'create';
        $profile = $operation === 'profile';
        $destructive = in_array($operation, ['delete', 'restore']);
        $allowed = $destructive ? ['confirmation', 'version'] : ['name', 'email', 'avatar', 'remove_avatar', ...($profile ? [] : ['is_active']), ...($create ? ['password'] : ['version'])];
        $errors = [];
        foreach (array_diff(array_keys($input), $allowed) as $key) {
            $errors[$key] = 'Kolom ini tidak boleh diubah melalui operasi ini.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        if (is_string($input['email'] ?? null)) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }
        $rules = $destructive ? ['confirmation' => 'required|accepted', 'version' => 'required|string|size:64'] : [
            'name' => [$create ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'email' => [$create ? 'required' : 'sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'avatar' => 'sometimes|nullable|file', 'remove_avatar' => 'sometimes|boolean',
            ...($profile ? [] : ['is_active' => 'sometimes|boolean']),
            ...($create ? ['password' => PasswordRules::rules()] : ['version' => 'required|string|size:64']),
        ];
        $data = Validator::make($input, $rules, ['required' => 'Kolom :attribute wajib diisi.', 'string' => 'Kolom :attribute harus berupa teks.', 'email' => 'Masukkan email yang sah.',
            'unique' => 'Email ini sudah digunakan, termasuk oleh akun yang terhapus.', 'max' => 'Kolom :attribute melebihi batas.', 'min' => 'Kolom :attribute terlalu pendek.',
            'regex' => 'Kata sandi harus memuat huruf besar, huruf kecil, angka dan simbol.', 'boolean' => 'Pilihan :attribute tidak sah.', 'file' => 'Unggahan avatar tidak sah.',
            'accepted' => 'Konfirmasi tindakan wajib diberikan.', 'size' => 'Versi data tidak sah. Muat ulang halaman.'], ['name' => 'nama', 'email' => 'email', 'password' => 'kata sandi', 'version' => 'versi data', 'is_active' => 'status akun', 'avatar' => 'avatar', 'remove_avatar' => 'hapus avatar'])->validate();
        if (! empty($data['avatar']) && ! empty($data['remove_avatar'])) {
            throw ValidationException::withMessages(['avatar' => 'Pilih unggah atau hapus avatar, bukan keduanya.']);
        }

        return $data;
    }
}
