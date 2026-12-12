<?php

namespace App\Modules\System\LoginLog\Application\Actions;

use App\Modules\System\LoginLog\Domain\LoginPrivacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordLoginOutcome
{
    public function execute(string $outcome, string $identifier, ?string $userId, Request $request): string
    {
        $id = (string) Str::ulid();
        DB::table('login_logs')->insert([
            'id' => $id, 'user_id' => $userId,
            'identifier_masked' => LoginPrivacy::identifier($identifier),
            'outcome' => $outcome, 'source' => 'web',
            'ip_address' => LoginPrivacy::ip($request->ip()),
            'user_agent' => LoginPrivacy::browser($request->userAgent() ?? ''), 'occurred_at' => now()->utc()->toIso8601String(), 'context' => json_encode(['critical' => true]),
        ]);

        return $id;
    }
}
