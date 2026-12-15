<?php

namespace App\Modules\System\UserManagement\Application\Actions;

use App\Modules\System\AccessControl\Application\Actions\EnsureSystemRoles;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateFirstAdministrator
{
    public function exists(): bool
    {
        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', AccessRules::RESERVED)->where('guard_name', 'web'))
            ->exists();
    }

    /** @param array{name: string, email: string, password: string} $input */
    public function __invoke(array $input): ?User
    {
        return DB::transaction(function () use ($input): ?User {
            app(EnsureSystemRoles::class)->execute();
            AccessRules::lockAdministrators();
            $role = Role::where('name', AccessRules::SYSTEM)->where('guard_name', 'web')->firstOrFail();

            if ($this->exists()) {
                return null;
            }

            $input['email'] = mb_strtolower(trim($input['email']));
            $input['name'] = trim($input['name']);
            $validated = Validator::make($input, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
            ])->validate();

            $user = new User($validated);
            $user->forceFill(['is_active' => true]);
            $user->save();
            $user->assignRole($role);

            return $user;
        });
    }
}
