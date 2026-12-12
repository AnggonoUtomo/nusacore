<?php

namespace App\Modules\System\ModuleRegistry\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Core\Modules\ModuleCatalog;
use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ModulesTable
{
    public function definition(User $actor): TableDefinition
    {
        Gate::forUser($actor)->authorize('viewAny', ModuleCatalog::class);

        return new TableDefinition(TableRegistry::MODULES, [
            ['key' => 'name', 'label' => 'Modul', 'sortable' => true, 'required' => true],
            ['key' => 'namespace', 'label' => 'Ruang nama', 'sortable' => true], ['key' => 'version', 'label' => 'Versi', 'sortable' => false],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true], ['key' => 'permissions', 'label' => 'Izin', 'sortable' => true],
            ['key' => 'dependencies', 'label' => 'Dependensi', 'sortable' => false],
        ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']], ['key' => 'namespace', 'label' => 'Ruang nama', 'options' => $this->namespaces()]], 'name');
    }

    private function namespaces(): array
    {
        $items = ['all' => 'Semua ruang nama'];
        foreach (app(ModuleCatalog::class)->all() as $m) {
            $namespace = explode('\\', $m['namespace']);
            $name = $namespace[1] === 'Modules' ? $namespace[2] : 'Core';
            $items[$name] = $name;
        }

        return $items;
    }

    public function for(Request $request): array
    {
        $actor = $request->user();
        $id = TableRegistry::MODULES;
        $definition = $this->definition($actor);
        $settings = app(TableSettings::class)->for($actor, $id);
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $saved = $request->filled('view') ? app(SavedTableViews::class)->owned($actor, $id, $request->input('view')) : null;
        if (! $saved && ! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $availability = app(ModuleAvailability::class);
        $rows = collect(app(ModuleCatalog::class)->all())->map(function ($m, $key) use ($availability) {
            $namespace = explode('\\', $m['namespace']);

            return ['id' => '0'.strtoupper(substr(hash('sha256', $key), 0, 25)), 'name' => $m['name'], 'key' => $key,
                'namespace' => $namespace[1] === 'Modules' ? $namespace[2] : 'Core', 'version' => $m['version'],
                'status' => $availability->active($key) ? 'Aktif' : ($m['enabled'] ? 'Dependensi nonaktif' : 'Nonaktif'),
                'permissions' => count($m['permissions']), 'dependencies' => implode(', ', $m['dependencies']) ?: 'Tidak ada'];
        })->values();
        $declared = array_keys(app(PermissionRegistry::class)->definitions());
        $summary = ['modules' => $rows->count(), 'permissions' => count($declared), 'synced' => Permission::where('guard_name', 'web')->whereIn('name', $declared)->count(), 'namespaces' => count($this->namespaces()) - 1];
        $rows = $rows->filter(fn ($r) => ($state['search'] === '' || mb_stripos($r['name'].' '.$r['key'].' '.$r['namespace'], $state['search']) !== false)
            && (($state['filters']['status'] ?? 'all') === 'all' || ($state['filters']['status'] === 'active') === ($r['status'] === 'Aktif'))
            && (($state['filters']['namespace'] ?? 'all') === 'all' || $state['filters']['namespace'] === $r['namespace']));
        $rows = $state['direction'] === 'asc' ? $rows->sortBy($state['sort'], SORT_NATURAL | SORT_FLAG_CASE) : $rows->sortByDesc($state['sort'], SORT_NATURAL | SORT_FLAG_CASE);
        $total = $rows->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $offset = ($state['page'] - 1) * $state['per_page'];
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'is_default' => $v->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $v->id])])->all();

        return ['summary' => $summary, 'table' => ['tableId' => $id, 'data' => $rows->slice($offset, $state['per_page'])->values()->all(), 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total, 'from' => $total ? $offset + 1 : 0, 'to' => min($total, $offset + $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id, 'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan dengan definisi terkini.' : null,
            'can' => ['bulk' => false, 'export' => false], 'routes' => ['index' => route('modules.index'), 'views' => route('table-views.store', ['table' => $id]), 'bulk' => '', 'export' => '']]];
    }
}
