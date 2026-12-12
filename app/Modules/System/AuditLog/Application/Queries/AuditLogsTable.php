<?php

namespace App\Modules\System\AuditLog\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AuditLogsTable
{
    public function definition(User $actor): TableDefinition
    {
        Gate::forUser($actor)->authorize('viewAny', AuditLog::class);
        $users = DB::table('users')->whereExists(fn ($q) => $q->selectRaw('1')->from('audit_logs')->whereColumn('audit_logs.actor_id', 'users.id')->orWhereColumn('audit_logs.effective_actor_id', 'users.id'))->orderBy('name')->limit(100)->get(['id', 'name']);
        $actors = ['all' => 'Semua aktor'];
        foreach ($users as $user) {
            $actors[$user->id] = mb_substr($user->name, 0, 80);
        }

        return new TableDefinition(TableRegistry::AUDIT_LOGS, [
            ['key' => 'created_at', 'label' => 'Waktu (WIB)', 'sortable' => true, 'required' => true],
            ['key' => 'original_actor', 'label' => 'Aktor asli', 'sortable' => false, 'required' => true],
            ['key' => 'effective_actor', 'label' => 'Aktor efektif', 'sortable' => false],
            ['key' => 'event', 'label' => 'Kejadian', 'sortable' => false, 'required' => true],
            ['key' => 'module', 'label' => 'Modul', 'sortable' => false],
            ['key' => 'subject', 'label' => 'Subjek', 'sortable' => false],
            ['key' => 'source', 'label' => 'Sumber', 'sortable' => false],
        ], [
            ['key' => 'module', 'label' => 'Modul', 'options' => ['all' => 'Semua modul', ...AuditLogData::MODULES]],
            ['key' => 'period', 'label' => 'Periode', 'options' => ['all' => '30 hari terakhir', 'today' => 'Hari ini', '7' => '7 hari terakhir', '90' => '90 hari terakhir', '180' => '180 hari terakhir', '365' => '365 hari terakhir']],
            ['key' => 'actor', 'label' => 'Aktor', 'options' => $actors],
            ['key' => 'event', 'label' => 'Kejadian', 'options' => ['all' => 'Semua kejadian', ...AuditLogData::events()]],
            ['key' => 'subject', 'label' => 'Subjek', 'options' => ['all' => 'Semua subjek', ...AuditLogData::SUBJECTS]],
        ], 'created_at');
    }

    private function base(User $actor)
    {
        Gate::forUser($actor)->authorize('viewAny', AuditLog::class);

        return AuditLog::query()->leftJoin('users as original', 'original.id', '=', 'audit_logs.actor_id')->leftJoin('users as effective', 'effective.id', '=', 'audit_logs.effective_actor_id')
            ->select(['audit_logs.*', 'original.name as original_name', 'effective.name as effective_name']);
    }

    public function query(User $actor, array $state)
    {
        $query = $this->base($actor);
        $period = $state['filters']['period'] ?? 'all';
        $days = ['all' => 30, 'today' => 1, '7' => 7, '90' => 90, '180' => 180, '365' => 365][$period] ?? 30;
        $from = Carbon::now('Asia/Jakarta')->startOfDay()->subDays($days - 1)->utc()->toIso8601String();
        $query->whereBetween('audit_logs.created_at', [$from, now()->utc()->toIso8601String()]);
        foreach (['module' => 'module', 'event' => 'event', 'subject' => 'subject_type'] as $key => $column) {
            if (($value = $state['filters'][$key] ?? 'all') !== 'all') {
                $query->where('audit_logs.'.$column, $value);
            }
        }
        if (($value = $state['filters']['actor'] ?? 'all') !== 'all') {
            $query->where(fn ($q) => $q->where('audit_logs.actor_id', $value)->orWhere('audit_logs.effective_actor_id', $value));
        }
        if (($search = $state['search'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $events = array_keys(array_filter(AuditLogData::events(), fn ($label, $key) => mb_stripos($label, $search) !== false || mb_stripos($key, $search) !== false, ARRAY_FILTER_USE_BOTH));
            $modules = array_keys(array_filter(AuditLogData::MODULES, fn ($label, $key) => mb_stripos($label, $search) !== false || mb_stripos($key, $search) !== false, ARRAY_FILTER_USE_BOTH));
            $subjects = array_keys(array_filter(AuditLogData::SUBJECTS, fn ($label) => mb_stripos($label, $search) !== false));
            $query->where(fn ($q) => $q->whereRaw("original.name ILIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("effective.name ILIKE ? ESCAPE '!'", [$pattern])
                ->orWhereIn('audit_logs.event', $events)->orWhereIn('audit_logs.module', $modules)->orWhereIn('audit_logs.subject_type', $subjects)
                ->orWhere(fn ($s) => $s->whereRaw("audit_logs.subject_id ~* '^[0-9A-HJKMNP-TV-Z]{26}$'")->whereRaw("audit_logs.subject_id ILIKE ? ESCAPE '!'", [$pattern])));
        }

        return $query->orderBy('audit_logs.created_at', ($state['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc')->orderBy('audit_logs.id');
    }

    public function find(User $actor, string $id): array
    {
        return app(AuditLogData::class)->for($this->base($actor)->where('audit_logs.id', $id)->firstOrFail(), true);
    }

    public function summary(User $actor): array
    {
        $query = $this->query($actor, ['filters' => [], 'search' => '']);
        $mutations = ['users.created', 'users.updated', 'users.profile_updated', 'users.deleted', 'users.restored', 'roles.created', 'roles.updated', 'roles.deleted', 'roles.assigned', 'settings.updated', 'permissions.synced'];
        $operational = (clone $query)->where('audit_logs.module', 'ApplicationShell')->whereIn('audit_logs.event', AuditLogData::OPERATIONAL)
            ->whereRaw("audit_logs.context->'critical' = 'false'::jsonb")->whereNull('audit_logs.impersonation_session_id')->whereColumn('audit_logs.actor_id', 'audit_logs.effective_actor_id')->count();
        $total = (clone $query)->count();

        return ['activities' => $total, 'changes' => (clone $query)->whereIn('audit_logs.event', $mutations)->count(), 'sensitive' => $total - $operational];
    }

    public function for(Request $request): array
    {
        $actor = $request->user();
        $id = TableRegistry::AUDIT_LOGS;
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
            ->map(fn ($row) => app(AuditLogData::class)->for($row))->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $view->id])])->all();

        return ['tableId' => $id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan dengan kolom, izin dan penyaring terkini.' : null,
            'can' => ['bulk' => false, 'export' => Gate::forUser($actor)->allows('export', AuditLog::class)],
            'routes' => ['index' => route('audit-logs.index'), 'views' => route('table-views.store', ['table' => $id]),
                'bulk' => '', 'export' => route('table-exports.store', ['table' => $id])]];
    }
}
