<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordAccessAudit
{
    public function execute(?User $actor, string $event, ?string $id, array $before, array $after, string $source = 'web'): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor?->id, 'effective_actor_id' => $actor?->id,
            'impersonation_session_id' => null, 'source' => $source, 'module' => 'AccessControl', 'event' => $event,
            'subject_type' => $event === 'roles.assigned' ? 'user' : ($event === 'permissions.synced' ? 'permission_registry' : 'role'), 'subject_id' => $id ?? 'access-control.permissions',
            'old_values' => json_encode($before), 'new_values' => json_encode($after), 'context' => json_encode(['critical' => true]), 'created_at' => now()]);
    }
}
