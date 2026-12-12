<?php

namespace App\Modules\System\Impersonation\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use Illuminate\Support\Str;

class RecordImpersonationAudit
{
    public function execute(ImpersonationSession $session, string $event): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $session->original_actor_id, 'effective_actor_id' => $session->target_user_id,
            'impersonation_session_id' => $session->id, 'source' => 'web', 'module' => 'Impersonation', 'event' => $event,
            'subject_type' => 'impersonation_session', 'subject_id' => $session->id, 'old_values' => null,
            'new_values' => json_encode(['mode' => $session->client_context['mode'], 'expires_at' => $session->expires_at->utc()->toIso8601String(), 'ended_reason' => $session->ended_reason]),
            'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()]);
    }
}
