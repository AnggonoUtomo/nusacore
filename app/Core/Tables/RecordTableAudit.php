<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordTableAudit
{
    public function execute(User $actor, string $event, string $subjectType, string $subjectId, array $metadata, string $tableId = TableRegistry::NOTIFICATIONS): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => null, 'source' => 'web', 'module' => 'ApplicationShell',
            'event' => $event, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'old_values' => null, 'new_values' => json_encode($metadata),
            'context' => json_encode(['table_id' => $tableId]), 'created_at' => now(),
        ]);
    }
}
