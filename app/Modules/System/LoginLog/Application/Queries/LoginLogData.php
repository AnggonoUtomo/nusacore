<?php

namespace App\Modules\System\LoginLog\Application\Queries;

use App\Modules\System\LoginLog\Domain\LoginPrivacy;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class LoginLogData
{
    public function for(LoginLog $row, User $actor): array
    {
        $known = in_array($row->outcome, ['success', 'logout'], true);
        $outcome = array_key_exists($row->outcome, LoginPrivacy::OUTCOMES) ? $row->outcome : 'unknown';
        $data = ['id' => $row->id, 'user_id' => $known ? $row->user_id : null,
            'identity' => $known && $row->user_name ? mb_substr($row->user_name, 0, 120) : LoginPrivacy::identifier($row->identifier_masked),
            'occurred_at' => $row->occurred_at->utc()->toIso8601String(), 'outcome' => $outcome,
            'outcome_label' => LoginPrivacy::OUTCOMES[$outcome] ?? 'Tidak dikenal', 'source' => $row->source === 'web' ? 'Web' : 'Sistem',
            'critical' => ($row->context['critical'] ?? null) !== false];
        if (Gate::forUser($actor)->allows('viewSensitive', LoginLog::class)) {
            $data['ip_address'] = LoginPrivacy::ip($row->ip_address);
            $data['user_agent'] = LoginPrivacy::browser($row->user_agent ?? '');
        }

        return $data;
    }
}
