<?php

namespace App\Modules\System\LoginLog\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\LoginLog\Domain\LoginPrivacy;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LoginLogsTable
{
    public function definition(User $actor): TableDefinition
    {
        Gate::forUser($actor)->authorize('viewAny', LoginLog::class);
        // Opsi hanya identitas yang pernah berhasil; nama percobaan gagal tidak dibocorkan.
        $users = DB::table('login_logs')->join('users', 'users.id', '=', 'login_logs.user_id')
            ->whereIn('outcome', ['success', 'logout'])->select('users.id', 'users.name')->distinct()->orderBy('users.name')->limit(100)->get();
        $options = ['all' => 'Semua pengguna'];
        foreach ($users as $user) {
            $options[$user->id] = mb_substr($user->name, 0, 80);
        }

        return new TableDefinition(TableRegistry::LOGIN_LOGS, [
            ['key' => 'occurred_at', 'label' => 'Waktu (WIB)', 'sortable' => true, 'required' => true],
            ['key' => 'identity', 'label' => 'Identitas', 'sortable' => false, 'required' => true],
            ['key' => 'ip_address', 'label' => 'IP tersamar', 'sortable' => false, 'permission' => 'system.login_logs.view_sensitive'],
            ['key' => 'user_agent', 'label' => 'Peramban', 'sortable' => false, 'permission' => 'system.login_logs.view_sensitive'],
            ['key' => 'outcome', 'label' => 'Hasil', 'sortable' => true],
            ['key' => 'source', 'label' => 'Sumber', 'sortable' => true],
        ], [
            ['key' => 'outcome', 'label' => 'Hasil', 'options' => ['all' => 'Semua hasil', ...LoginPrivacy::OUTCOMES]],
            ['key' => 'period', 'label' => 'Periode', 'options' => ['all' => '30 hari terakhir', 'today' => 'Hari ini', '7' => '7 hari terakhir', '90' => '90 hari terakhir', '180' => '180 hari terakhir', '365' => '365 hari terakhir']],
            ['key' => 'user', 'label' => 'Pengguna', 'options' => $options],
            ['key' => 'source', 'label' => 'Sumber', 'options' => ['all' => 'Semua sumber', 'web' => 'Web']],
        ], 'occurred_at');
    }

    private function base(User $actor)
    {
        Gate::forUser($actor)->authorize('viewAny', LoginLog::class);
        $columns = ['login_logs.id', 'login_logs.user_id', 'login_logs.identifier_masked', 'login_logs.outcome', 'login_logs.source', 'login_logs.occurred_at', 'login_logs.context', 'users.name as user_name'];
        if (Gate::forUser($actor)->allows('viewSensitive', LoginLog::class)) {
            $columns = [...$columns, 'login_logs.ip_address', 'login_logs.user_agent'];
        }

        return LoginLog::query()->leftJoin('users', 'users.id', '=', 'login_logs.user_id')->select($columns);
    }

    public function query(User $actor, array $state)
    {
        $query = $this->base($actor);
        $period = $state['filters']['period'] ?? 'all';
        $days = ['all' => 30, 'today' => 1, '7' => 7, '90' => 90, '180' => 180, '365' => 365][$period] ?? 30;
        $from = Carbon::now('Asia/Jakarta')->startOfDay()->subDays($days - 1)->utc()->toIso8601String();
        $query->whereBetween('occurred_at', [$from, now()->utc()->toIso8601String()]);
        foreach (['outcome', 'source'] as $filter) {
            if (($value = $state['filters'][$filter] ?? 'all') !== 'all') {
                $query->where('login_logs.'.$filter, $value);
            }
        }
        if (($value = $state['filters']['user'] ?? 'all') !== 'all') {
            $query->where('login_logs.user_id', $value);
        }
        if (($search = $state['search'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $sensitive = Gate::forUser($actor)->allows('viewSensitive', LoginLog::class);
            $query->where(function ($match) use ($pattern, $sensitive): void {
                $match->whereRaw("identifier_masked ILIKE ? ESCAPE '!'", [$pattern])
                    ->orWhere(fn ($names) => $names->whereIn('outcome', ['success', 'logout'])->whereRaw("users.name ILIKE ? ESCAPE '!'", [$pattern]));
                if ($sensitive) {
                    $match->orWhereRaw("ip_address ILIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }

        $sort = in_array($state['sort'] ?? '', ['occurred_at', 'outcome', 'source'], true) ? $state['sort'] : 'occurred_at';

        return $query->orderBy('login_logs.'.$sort, ($state['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc')->orderBy('login_logs.id');
    }

    public function find(User $actor, string $id): array
    {
        return app(LoginLogData::class)->for($this->base($actor)->where('login_logs.id', $id)->firstOrFail(), $actor);
    }

    public function summary(User $actor): array
    {
        $query = $this->query($actor, ['filters' => [], 'search' => '']);

        return ['success' => (clone $query)->where('outcome', 'success')->count(),
            'failure' => (clone $query)->whereIn('outcome', ['failure', 'blocked'])->count(),
            'users' => (clone $query)->where('outcome', 'success')->distinct()->count('login_logs.user_id')];
    }

    public function for(Request $request): array
    {
        $actor = $request->user();
        $id = TableRegistry::LOGIN_LOGS;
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
            ->map(fn ($row) => app(LoginLogData::class)->for($row, $actor))->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $view->id])])->all();

        return ['tableId' => $id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan dengan kolom, izin dan penyaring terkini.' : null,
            'can' => ['bulk' => false, 'export' => Gate::forUser($actor)->allows('export', LoginLog::class)],
            'routes' => ['index' => route('login-logs.index'), 'views' => route('table-views.store', ['table' => $id]),
                'bulk' => '', 'export' => route('table-exports.store', ['table' => $id])]];
    }
}
