<?php

namespace App\Modules\System\AuditLog\Application\Queries;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OwnActivityTimeline
{
    public function for(User $actor): array
    {
        if (! Gate::forUser($actor)->allows('audit.viewOwnTimeline')) {
            return ['state' => 'forbidden', 'data' => [], 'has_more' => false];
        }
        $rows = DB::table('audit_logs as audit')
            ->leftJoin('users as original', 'original.id', '=', 'audit.actor_id')
            ->leftJoin('users as effective', 'effective.id', '=', 'audit.effective_actor_id')
            ->where(fn ($query) => $query->where('audit.actor_id', $actor->id)->orWhere('audit.effective_actor_id', $actor->id))
            ->whereIn('audit.event', array_keys(ActivityPresentation::EVENTS))
            ->orderByDesc('audit.created_at')->orderByDesc('audit.id')->limit(11)
            ->get(['audit.id', 'audit.event', 'audit.source', 'audit.created_at', 'audit.actor_id', 'audit.effective_actor_id',
                'audit.impersonation_session_id', 'audit.new_values', 'original.name as original_name', 'effective.name as effective_name']);

        return ['state' => 'ready', 'data' => $rows->take(10)->map(fn ($row) => app(ActivityPresentation::class)->from($row, $actor->id))->values()->all(),
            'has_more' => $rows->count() > 10];
    }
}
