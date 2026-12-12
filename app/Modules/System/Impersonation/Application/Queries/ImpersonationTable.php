<?php

namespace App\Modules\System\Impersonation\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ImpersonationTable
{
    public function targets(User $actor): array
    {
        Gate::forUser($actor)->authorize('viewAny', ImpersonationSession::class);

        return User::with(['roles.permissions', 'permissions'])->where('is_active', true)->where('id', '!=', $actor->id)->orderBy('name')->limit(200)->get()->filter(fn ($u) => app(ImpersonationPolicy::class)->eligible($actor, $u))->take(100)->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values()->all();
    }

    public function definition(User $actor): TableDefinition
    {
        Gate::forUser($actor)->authorize('viewAny', ImpersonationSession::class);

        return new TableDefinition(TableRegistry::IMPERSONATIONS, [
            ['key' => 'started_at', 'label' => 'Mulai (WIB)', 'sortable' => true, 'required' => true], ['key' => 'original_actor', 'label' => 'Operator', 'sortable' => false], ['key' => 'target', 'label' => 'Target', 'sortable' => false, 'required' => true], ['key' => 'reason', 'label' => 'Alasan', 'sortable' => false], ['key' => 'mode', 'label' => 'Mode', 'sortable' => false], ['key' => 'status', 'label' => 'Status', 'sortable' => false], ['key' => 'ended_at', 'label' => 'Selesai (WIB)', 'sortable' => false],
        ], [['key' => 'period', 'label' => 'Periode', 'options' => ['all' => '30 hari terakhir', '7' => '7 hari terakhir', '90' => '90 hari terakhir', '365' => '365 hari terakhir']], ['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'active' => 'Aktif', 'ended' => 'Selesai', 'expired' => 'Kedaluwarsa']]], 'started_at');
    }

    public function query(User $actor, array $state)
    {
        Gate::forUser($actor)->authorize('viewAny', ImpersonationSession::class);
        $days = ['all' => 30, '7' => 7, '90' => 90, '365' => 365][$state['filters']['period'] ?? 'all'] ?? 30;
        $q = ImpersonationSession::query()->leftJoin('users as original', 'original.id', '=', 'impersonation_sessions.original_actor_id')->leftJoin('users as target', 'target.id', '=', 'impersonation_sessions.target_user_id')->where('original_actor_id', $actor->id)->whereBetween('started_at', [now()->subDays($days)->utc()->toIso8601String(), now()->utc()->toIso8601String()])->select(['impersonation_sessions.*', 'original.name as original_name', 'target.name as target_name']);
        $status = $state['filters']['status'] ?? 'all';
        if ($status === 'active') {
            $q->whereNull('ended_at')->where('expires_at', '>', now()->utc()->toIso8601String());
        }
        if ($status === 'ended') {
            $q->whereNotNull('ended_at')->where('ended_reason', '!=', 'expired');
        }
        if ($status === 'expired') {
            $q->where(fn ($s) => $s->where('ended_reason', 'expired')->orWhere(fn ($t) => $t->whereNull('ended_at')->where('expires_at', '<=', now()->utc()->toIso8601String())));
        }
        if (($search = $state['search'] ?? '') !== '') {
            $p = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $q->where(fn ($s) => $s->whereRaw("original.name ILIKE ? ESCAPE '!'", [$p])->orWhereRaw("target.name ILIKE ? ESCAPE '!'", [$p]));
        }

        return $q->orderBy('started_at', ($state['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc')->orderBy('impersonation_sessions.id');
    }

    public function data(ImpersonationSession $s): array
    {
        return ['id' => $s->id, 'original_actor' => $s->original_name ?? 'Operator tidak tersedia', 'target' => $s->target_name ?? 'Target tidak tersedia', 'reason' => $s->reason, 'started_at' => $s->started_at->utc()->toIso8601String(), 'ended_at' => $s->ended_at?->utc()->toIso8601String(), 'mode' => ($s->client_context['mode'] ?? '') === 'controlled_write' ? 'Tulis terbatas' : 'Baca saja', 'status' => $s->ended_reason === 'expired' || (! $s->ended_at && $s->expires_at->isPast()) ? 'Kedaluwarsa' : ($s->ended_at ? 'Selesai' : 'Aktif')];
    }

    public function summary(User $actor): array
    {
        $q = $this->query($actor, []);

        return ['active' => (clone $q)->whereNull('ended_at')->where('expires_at', '>', now()->utc()->toIso8601String())->count(), 'ended' => (clone $q)->whereNotNull('ended_at')->count(), 'denied' => DB::table('audit_logs')->where('actor_id', $actor->id)->where('event', 'impersonation.denied')->where('created_at', '>=', now()->subDays(30)->utc()->toIso8601String())->count()];
    }

    public function for(Request $request): array
    {
        $actor = $request->user();
        $id = TableRegistry::IMPERSONATIONS;
        $definition = $this->definition($actor);
        $settings = app(TableSettings::class)->for($actor, $id);
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $saved = $request->filled('view') ? app(SavedTableViews::class)->owned($actor, $id, $request->input('view')) : null;
        if (! $saved && ! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $query = $this->query($actor, $state);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $data = $query->forPage($state['page'], $state['per_page'])->get()
            ->map(fn ($row) => $this->data($row))->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $view->id])])->all();

        return ['tableId' => $id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan dengan kolom, izin dan penyaring terkini.' : null,
            'can' => ['bulk' => false, 'export' => false],
            'routes' => ['index' => route('impersonation.index'), 'views' => route('table-views.store', ['table' => $id]),
                'bulk' => '', 'export' => route('table-exports.store', ['table' => $id])]];
    }
}
