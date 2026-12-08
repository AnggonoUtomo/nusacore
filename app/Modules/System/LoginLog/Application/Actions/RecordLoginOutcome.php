<?php

namespace App\Modules\System\LoginLog\Application\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

class RecordLoginOutcome
{
    public function execute(string $outcome, string $identifier, ?string $userId, Request $request): void
    {
        $local = explode('@', $identifier, 2)[0];
        $agent = $request->userAgent() ?? '';
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Lainnya',
        };
        $ip = $request->ip();
        DB::table('login_logs')->insert([
            'id' => (string) Str::ulid(), 'user_id' => $userId,
            'identifier_masked' => mb_substr($local, 0, 1).'***@***',
            'outcome' => $outcome, 'source' => 'web',
            'ip_address' => $ip && filter_var($ip, FILTER_VALIDATE_IP) ? IpUtils::anonymize($ip) : null,
            'user_agent' => $browser, 'occurred_at' => now(), 'context' => json_encode(['critical' => true]),
        ]);
    }
}
