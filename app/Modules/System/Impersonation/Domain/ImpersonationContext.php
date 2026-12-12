<?php

namespace App\Modules\System\Impersonation\Domain;

use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ImpersonationContext
{
    public ?User $original = null;

    public ?User $target = null;

    public ?ImpersonationSession $session = null;

    public function clear(): void
    {
        $this->original = null;
        $this->target = null;
        $this->session = null;
    }

    public function writableNotifications(): bool
    {
        return $this->session?->client_context['mode'] === 'controlled_write'
            && $this->original?->can('system.notifications.bulk_read') && $this->target?->can('system.notifications.bulk_read');
    }

    public function share(): ?array
    {
        return $this->session ? ['id' => $this->session->id, 'original_name' => $this->original->name, 'target_name' => $this->target->name,
            'expires_at' => $this->session->expires_at->utc()->toIso8601String(), 'server_now' => now()->utc()->toIso8601String(), 'mode' => $this->session->client_context['mode']] : null;
    }
}
