<?php

namespace App\Modules\System\GlobalSettings\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordSettingsAudit
{
    public function execute(User $actor, array $before, array $after): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => null, 'source' => 'web', 'module' => 'GlobalSettings', 'event' => 'settings.updated',
            'subject_type' => 'global_settings', 'subject_id' => 'global-settings', 'old_values' => json_encode($before),
            'new_values' => json_encode($after), 'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()]);
    }
}
