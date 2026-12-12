<?php

namespace App\Modules\System\Impersonation\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class StartImpersonation
{
    public const MARKER = 'nusacore.impersonation';

    public static function binding(string $sessionId): string
    {
        return hash_hmac('sha256', 'NC:impersonation:'.$sessionId, config('app.key'));
    }

    public function execute(Request $request, array $input): void
    {
        abort_if($request->session()->has(self::MARKER), 403);
        $actor = $request->user();
        try {
            $session = DB::transaction(function () use ($actor, $input, $request): ImpersonationSession {
                $original = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $target = User::withTrashed()->whereKey($input['target_user_id'])->lockForUpdate()->firstOrFail();
                abort_unless(app(ImpersonationPolicy::class)->eligible($original, $target), 403);
                // ID baru menghapus sesi lama; tidak membuat login/remember token target.
                $request->session()->regenerate(true);
                $request->session()->regenerateToken();
                $minutes = max(1, min(15, (int) app(SettingsValues::class)->get('security.impersonation.max_minutes')));
                $session = ImpersonationSession::create(['original_actor_id' => $original->id, 'target_user_id' => $target->id,
                    'reason' => $input['reason'], 'started_at' => now()->utc()->toIso8601String(), 'expires_at' => now()->addMinutes($minutes)->utc()->toIso8601String(),
                    'client_context' => ['binding' => self::binding($request->session()->getId()), 'mode' => $input['mode']]]);
                app(RecordImpersonationAudit::class)->execute($session, 'impersonation.started');

                return $session;
            });
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) {
                app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'Impersonation', 'event' => 'impersonation.denied', 'subject_type' => 'impersonation_session', 'subject_id' => 'denied', 'old_values' => null, 'new_values' => '{}', 'context' => '{"critical":true}', 'created_at' => now()->utc()->toIso8601String()]);
            }
            throw $e;
        }
        $request->session()->put(self::MARKER, $session->id);
        Inertia::clearHistory();
    }
}
