<?php

namespace App\Core\Tables;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordTableAudit
{
    public function execute(User $actor, string $event, string $subjectType, string $subjectId, array $metadata, string $tableId = TableRegistry::NOTIFICATIONS): void
    {
        $context = app(ImpersonationContext::class);
        app(RecordAudit::class)->execute([
            'id' => (string) Str::ulid(), 'actor_id' => $context->original?->id ?? $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => $context->session?->id, 'source' => 'web', 'module' => 'ApplicationShell',
            'event' => $event, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'old_values' => null, 'new_values' => json_encode($metadata),
            'context' => json_encode(['table_id' => $tableId, 'critical' => $context->session !== null]), 'created_at' => now()->utc()->toIso8601String(),
        ]);
    }
}
