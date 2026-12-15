<?php

namespace App\Modules\System\Identity\Policies;

use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class TokenPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->needsEmailVerification() && ! app(ImpersonationContext::class)->session && $user->can('system.tokens.view');
    }

    public function create(User $user): bool
    {
        return ! $user->needsEmailVerification() && $user->can('system.tokens.create');
    }

    public function delete(User $user, PersonalAccessToken $token): bool
    {
        return $user->id === $token->tokenable_id && $token->tokenable_type === $user->getMorphClass() && $user->can('system.tokens.revoke');
    }
}
