<?php

namespace App\Modules\System\Impersonation\Application\Actions;

use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use Illuminate\Support\Facades\DB;

class EndImpersonation
{
    public function execute(string $id, string $reason = 'manual'): void
    {
        DB::transaction(function () use ($id, $reason): void {
            $session = ImpersonationSession::whereKey($id)->lockForUpdate()->first();
            if (! $session || $session->ended_at) {
                return;
            }
            $expired = $session->expires_at->isPast();
            $session->forceFill(['ended_at' => $expired ? $session->expires_at : now()->utc()->toIso8601String(), 'ended_reason' => $expired ? 'expired' : $reason])->save();
            app(RecordImpersonationAudit::class)->execute($session, $expired ? 'impersonation.expired' : 'impersonation.stopped');
        });
    }
}
