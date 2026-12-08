<?php

namespace App\Modules\System\AuditLog\Application\Actions;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordSecurityAudit
{
    public function execute(User $actor, string $event, string $tokenId, string $source, array $safeValues): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => null, 'source' => $source, 'module' => 'Identity',
            'event' => $event, 'subject_type' => 'personal_access_token', 'subject_id' => $tokenId,
            'old_values' => null, 'new_values' => json_encode($safeValues),
            'context' => json_encode(['critical' => true]), 'created_at' => now(),
        ]);
    }
}
