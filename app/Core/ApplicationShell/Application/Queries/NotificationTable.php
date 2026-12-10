<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class NotificationTable
{
    public function query(User $actor, array $state)
    {
        Gate::forUser($actor)->authorize('viewAny', DatabaseNotification::class);
        $query = $actor->notifications()->reorder();
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $query->whereRaw("(data->>'title' ILIKE ? OR data->>'message' ILIKE ?)", [$pattern, $pattern]);
        }
        if ($state['filters']['status'] !== 'all') {
            $state['filters']['status'] === 'unread' ? $query->whereNull('read_at') : $query->whereNotNull('read_at');
        }
        if ($state['filters']['category'] !== 'all') {
            $query->where('data->category', $state['filters']['category']);
        }

        return $query->orderBy($state['sort'] === 'title' ? 'data->title' : $state['sort'], $state['direction'])->orderBy('id', 'desc');
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $definition = app(TableRegistry::class)->definition(TableRegistry::NOTIFICATIONS, $actor);
        $settings = app(TableSettings::class)->for($actor, $definition->id);
        $saved = null;
        if ($request->filled('view')) {
            abort_unless(Str::isUlid($request->input('view')), 404);
            $saved = app(SavedTableViews::class)->owned($actor, $definition->id, $request->input('view'));
        } elseif (! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $definition->id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $query = $this->query($actor, $state);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $allowed = array_flip(['id', ...array_column($definition->columnsFor($actor), 'key')]);
        $data = $query->forPage($state['page'], $state['per_page'])->get()->map(fn ($item) => array_intersect_key(NotificationData::from($item), $allowed))->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $definition->id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default,
            'url' => route('table-views.update', ['table' => $definition->id, 'view' => $view->id]),
        ])->all();

        return ['tableId' => $definition->id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters,
            'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan karena kolom, izin atau pengaturan telah berubah.' : null,
            'can' => ['bulk' => Gate::forUser($actor)->allows('bulkRead', DatabaseNotification::class),
                'export' => Gate::forUser($actor)->allows('export', DatabaseNotification::class)],
            'routes' => ['index' => route('notifications.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => route('notifications.bulk-read'), 'export' => route('table-exports.store', ['table' => $definition->id])]];
    }
}
