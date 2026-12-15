<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordAccountAudit
{
    public function execute(User $user, string $event, array $safeValues = [], string $source = 'web'): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $user->id, 'effective_actor_id' => $user->id, 'impersonation_session_id' => null,
            'source' => $source, 'module' => 'Identity', 'event' => $event, 'subject_type' => 'user', 'subject_id' => $user->id,
            'old_values' => null, 'new_values' => json_encode($safeValues), 'context' => json_encode(['critical' => true]), 'created_at' => now()]);
    }
}
