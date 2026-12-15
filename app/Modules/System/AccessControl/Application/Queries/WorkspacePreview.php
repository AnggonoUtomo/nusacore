<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WorkspacePreview
{
    public function for(Request $request, ?Role $selected): array
    {
        $input = $request->validate([
            'preview_mode' => 'sometimes|in:role,user', 'preview_role' => 'sometimes|nullable|ulid',
            'preview_user' => 'sometimes|nullable|ulid', 'preview_search' => 'sometimes|nullable|string|min:3|max:80',
        ], ['*' => 'Pilihan pratinjau tidak sah. Pencarian memerlukan sedikitnya tiga karakter.']);
        $actor = $request->user();
        $canUsers = Gate::allows('system.permissions.view') && Gate::allows('viewAny', User::class);
        $mode = $input['preview_mode'] ?? 'role';
        $active = true;
        if ($mode === 'user') {
            abort_unless($canUsers, 403);
            $target = isset($input['preview_user']) ? User::findOrFail($input['preview_user']) : $actor;
            $effective = app(EffectivePermissions::class)->for($actor, $target);
            $active = $effective['active'];
            $items = $effective['permissions'];
            $search = $input['preview_search'] ?? '';
            $users = User::query()->when($search !== '', fn ($query) => $query->whereRaw('LOWER(name) LIKE ? ESCAPE \'!\'', ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%']))
                ->orderBy('name')->limit(30)->get(['id', 'name']);
            $options = $users->prepend($target)->unique('id')->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])->values()->all();
            $note = $active ? 'Izin efektif akun saat ini, termasuk seluruh peran dan izin langsung. Pemeriksaan server tetap berlaku pada setiap tindakan.' : 'Akun nonaktif tidak memiliki akses efektif, meskipun peran masih ditetapkan.';
        } else {
            $target = isset($input['preview_role']) ? AccessRules::visibleQuery($actor)->findOrFail($input['preview_role']) : $selected;
            if ($target) {
                Gate::authorize('view', $target);
            }
            $registry = app(PermissionRegistry::class);
            $items = $target ? $target->permissions()->whereIn('name', array_keys($registry->definitions()))->orderBy('name')->get()->map(fn ($permission) => $registry->metadata($permission))->all() : [];
            $options = AccessRules::visibleQuery($actor)->orderBy('name')->get(['id', 'name'])->toArray();
            $note = 'Gambaran izin peran pada akun aktif. Peran lain, izin langsung, status akun dan pembatasan objek dapat mengubah akses pengguna. Tidak ada perubahan sesi.';
        }
        $names = array_column($items, 'name');
        $menus = $active ? ['Beranda', 'Profil saya', 'Notifikasi', 'Akses saya'] : [];
        foreach (['system.login_logs.view' => 'Log Masuk', 'system.settings.view' => 'Pengaturan Global', 'system.users.view' => 'Pengguna', 'system.roles.view' => 'Role & permission', 'system.permissions.view' => 'Daftar izin', 'system.tokens.view' => 'Token API'] as $permission => $label) {
            if (in_array($permission, $names, true)) {
                $menus[] = $label;
            }
        }

        return ['mode' => $mode, 'target' => $target?->id ?? '', 'options' => $options, 'permissions' => $items, 'active' => $active,
            'canPreviewUsers' => $canUsers, 'search' => $input['preview_search'] ?? '', 'menus' => $menus,
            'actions' => array_values(array_map(fn ($item) => $item['group'].' · '.$item['label'], array_filter($items, fn ($item) => ! str_ends_with($item['name'], '.view')))), 'note' => $note];
    }
}
