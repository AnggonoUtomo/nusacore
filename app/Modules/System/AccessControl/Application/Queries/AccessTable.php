<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Http\Request;

class AccessTable
{
    public function for(Request $request, string $id): array
    {
        $actor = $request->user();
        $definition = app(TableRegistry::class)->definition($id, $actor);
        $settings = app(TableSettings::class)->for($actor, $id);
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $saved = $request->filled('view') ? app(SavedTableViews::class)->owned($actor, $id, $request->input('view')) : null;
        if (! $saved && ! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $roles = $id === TableRegistry::ROLES;
        $query = $roles ? Role::query()->with('permissions')->withCount('users') : Permission::query();
        $query->where('guard_name', 'web');
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $query->whereRaw('name ILIKE ?', [$pattern]);
        }
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $items = $query->orderBy($state['sort'], $state['direction'])->orderBy('id')->forPage($state['page'], $state['per_page'])->get();
        $data = $items->map(fn ($item) => $roles ? app(AccessData::class)->role($item, $actor) : [...app(PermissionRegistry::class)->metadata($item), 'guard_name' => $item->guard_name])->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $view->id]),
        ])->all();

        return ['tableId' => $id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan dengan izin dan kolom terkini.' : null,
            'can' => ['bulk' => false, 'export' => false], 'routes' => ['index' => route(app(TableRegistry::class)->indexRoute($id)),
                'views' => route('table-views.store', ['table' => $id]), 'bulk' => '', 'export' => '']];
    }
}
