<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordSecurityAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RevokeToken
{
    public function execute(User $actor, string $tokenId, string $source): void
    {
        DB::transaction(function () use ($actor, $tokenId, $source): void {
            $token = $actor->tokens()->whereKey($tokenId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('delete', $token);
            app(RecordSecurityAudit::class)->execute($actor, 'token.revoked', (string) $token->id, $source, []);
            $token->delete();
        });
    }
}
