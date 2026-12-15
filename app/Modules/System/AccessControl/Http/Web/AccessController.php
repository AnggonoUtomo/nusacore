<?php

namespace App\Modules\System\AccessControl\Http\Web;

use App\Core\Tables\TableRegistry;
use App\Modules\System\AccessControl\Application\Actions\AssignUserRoles;
use App\Modules\System\AccessControl\Application\Actions\MutateRole;
use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Application\Queries\AccessTable;
use App\Modules\System\AccessControl\Application\Queries\EffectivePermissions;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Application\Queries\WorkspacePreview;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AccessController
{
    public function roles(Request $request, ?string $role = null): Response
    {
        Gate::authorize('viewAny', Role::class);
        $table = app(AccessTable::class)->for($request, TableRegistry::ROLES);
        $id = $role ?? ($table['data'][0]['id'] ?? null);
        $selected = $id ? AccessRules::visibleQuery($request->user())->with('permissions')->findOrFail($id) : null;
        if ($selected) {
            Gate::authorize('view', $selected);
        }

        return Inertia::render('System/Access/Roles', ['table' => $table,
            'accessPreview' => fn () => app(WorkspacePreview::class)->for($request, $selected),
            'selectedRole' => $selected ? app(AccessData::class)->role($selected, $request->user()) : null,
            'permissionOptions' => fn () => app(AccessData::class)->permissionOptions($request->user()),
            'tableResult' => fn () => $request->session()->get('tableResult'),
            'summary' => ['roles' => AccessRules::visibleQuery($request->user())->count(), 'permissions' => count(app(PermissionRegistry::class)->definitions()),
                'assignments' => DB::table('model_has_roles')->join('users', 'users.id', '=', 'model_has_roles.model_id')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereNotIn('roles.name', AccessRules::hiddenNames($request->user()))
                    ->where('model_type', 'user')->where('roles.guard_name', 'web')->where('users.is_active', true)->whereNull('users.deleted_at')->count()]]);
    }

    public function store(Request $request, MutateRole $action): RedirectResponse
    {
        $role = $action->execute($request->user(), 'create', $request->except('_token', '_method'));

        return to_route('roles.index', [], 303)->with('tableResult', ['results' => [['id' => $role->id, 'status' => 'success', 'message' => 'Peran berhasil dibuat.']]]);
    }

    public function update(Request $request, string $role, MutateRole $action): RedirectResponse
    {
        $action->execute($request->user(), 'update', $request->except('_token', '_method'), $role);

        return back(303)->with('tableResult', ['results' => [['id' => $role, 'status' => 'success', 'message' => 'Peran berhasil diperbarui.']]]);
    }

    public function destroy(Request $request, string $role, MutateRole $action): RedirectResponse
    {
        $action->execute($request->user(), 'delete', $request->except('_token', '_method'), $role);

        return to_route('roles.index', [], 303)->with('tableResult', ['results' => [['id' => $role, 'status' => 'success', 'message' => 'Peran kosong berhasil dihapus.']]]);
    }

    public function assign(Request $request, string $user, AssignUserRoles $action): RedirectResponse
    {
        $action->execute($request->user(), $user, $request->except('_token', '_method'));

        return back(303)->with('tableResult', ['results' => [['id' => $user, 'status' => 'success', 'message' => 'Penugasan peran berhasil diperbarui.']]]);
    }

    public function permissions(Request $request): Response
    {
        Gate::authorize('system.permissions.view');

        return Inertia::render('System/Access/Permissions', ['table' => fn () => app(AccessTable::class)->for($request, TableRegistry::ACCESS_PERMISSIONS)]);
    }

    public function preview(Request $request, ?string $user = null): Response
    {
        $request->validate(['module' => 'sometimes|nullable|string'], ['*' => 'Modul pratinjau tidak sah.']);
        $target = $user ? User::findOrFail($user) : $request->user();

        return Inertia::render('System/Access/Effective', ['preview' => app(EffectivePermissions::class)->for($request->user(), $target, $request->query('module')),
            'modules' => array_values(array_unique(array_values(app(PermissionRegistry::class)->definitions())))]);
    }
}
