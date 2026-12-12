<?php

namespace App\Modules\System\UserManagement\Http\Web;

use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableValidation;
use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Application\Queries\UsersTable;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController
{
    public function index(Request $request): Response
    {
        return $this->workspace($request);
    }

    private function workspace(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('System/Users/Index', [
            'table' => fn () => app(UsersTable::class)->for($request),
            'tableResult' => fn () => $request->session()->get('tableResult'),
            'tableExport' => fn () => app(TableExports::class)->status($request->user(), $request->query('export'), TableRegistry::USERS),
            'summary' => fn () => ['total' => User::count(), 'active' => User::where('is_active', true)->count(), 'inactive' => User::where('is_active', false)->count(), 'deleted' => User::onlyTrashed()->count()],
        ]);
    }

    public function show(Request $request, string $user): Response
    {
        $target = User::withTrashed()->findOrFail($user);
        Gate::authorize('view', $target);

        return Inertia::render('System/Users/Show', ['user' => app(UserData::class)->for($target, $request->user(), true),
            'roleAssignment' => Gate::allows('access.assignRoles', $target) ? app(AccessData::class)->assignment($request->user(), $target) : null,
            'links' => $this->links($request, $target)]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        Gate::authorize('create', User::class);

        return Inertia::render('System/Users/Form', ['user' => null, 'links' => $this->links($request)]);
    }

    public function edit(Request $request, string $user): Response
    {
        $target = User::withTrashed()->findOrFail($user);
        Gate::authorize('view', $target);
        Gate::authorize('update', $target);

        return Inertia::render('System/Users/Form', ['user' => app(UserData::class)->for($target, $request->user(), true), 'links' => $this->links($request, $target)]);
    }

    private function context(Request $request): array
    {
        return $request->only(['search', 'filters', 'sort', 'direction', 'page', 'per_page', 'columns', 'view']);
    }

    private function links(Request $request, ?User $target = null): array
    {
        $context = $this->context($request);

        return ['index' => route('users.index', $context),
            'submit' => route($target ? 'users.update' : 'users.store', [...$context, ...($target ? ['user' => $target->id] : [])]),
            'show' => $target ? route('users.show', ['user' => $target->id, ...$context]) : null,
            'edit' => $target ? route('users.edit', ['user' => $target->id, ...$context]) : null];
    }

    private function mutationInput(Request $request): array
    {
        // Konteks daftar berada di query, bukan atribut mutasi pengguna.
        $input = [...($request->isJson() ? $request->json()->all() : $request->request->all()), ...$request->allFiles()];
        unset($input['_token'], $input['_method']);

        return $input;
    }

    public function store(Request $request, MutateUser $action): RedirectResponse
    {
        $target = $action->execute($request->user(), 'create', $this->mutationInput($request));

        return to_route('users.show', ['user' => $target->id, ...$this->context($request)], 303)->with('tableResult', $this->result($target->id, 'Pengguna berhasil dibuat.'));
    }

    public function update(Request $request, string $user, MutateUser $action): RedirectResponse
    {
        $action->execute($request->user(), 'update', $this->mutationInput($request), $user);

        return to_route('users.show', ['user' => $user, ...$this->context($request)], 303)->with('tableResult', $this->result($user, 'Perubahan pengguna disimpan.'));
    }

    public function destroy(Request $request, string $user, MutateUser $action): RedirectResponse
    {
        $action->execute($request->user(), 'delete', $this->mutationInput($request), $user);

        return back(303)->with('tableResult', $this->result($user, 'Pengguna dihapus sementara.'));
    }

    public function restore(Request $request, string $user, MutateUser $action): RedirectResponse
    {
        $action->execute($request->user(), 'restore', $this->mutationInput($request), $user);

        return back(303)->with('tableResult', $this->result($user, 'Pengguna dipulihkan.'));
    }

    public function profile(Request $request, MutateUser $action): RedirectResponse
    {
        $action->execute($request->user(), 'profile', $this->mutationInput($request), $request->user()->id);

        return back(303);
    }

    public function avatar(Request $request, string $user, string $media, ManageMediaAttachment $service): StreamedResponse
    {
        $id = filter_var($media, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $service->download($request->user(), User::findOrFail($user), $id);
    }

    public function bulkDisable(Request $request, MutateUser $action): RedirectResponse
    {
        Gate::authorize('bulkUpdate', User::class);
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|ulid|distinct'], [...TableValidation::MESSAGES, 'ids.*.ulid' => 'Pengenal pengguna tidak sah.'], [...TableValidation::ATTRIBUTES, 'ids' => 'pilihan pengguna']);
        $results = [];
        foreach ($data['ids'] as $id) {
            $target = User::find($id);
            try {
                if (! $target) {
                    throw new AuthorizationException;
                }
                Gate::authorize('update', $target);
                if (! $target->is_active) {
                    $results[] = ['id' => $id, 'status' => 'unchanged', 'message' => 'Sudah nonaktif.'];

                    continue;
                }
                $action->execute($request->user(), 'update', ['is_active' => false, 'version' => app(UserData::class)->version($target)], $id);
                $results[] = ['id' => $id, 'status' => 'success', 'message' => 'Pengguna dinonaktifkan.'];
            } catch (ValidationException $e) {
                $results[] = ['id' => $id, 'status' => 'failed', 'message' => collect($e->errors())->flatten()->first()];
            } catch (AuthorizationException|ModelNotFoundException) {
                $results[] = ['id' => $id, 'status' => 'failed', 'message' => 'Pengguna tidak tersedia atau tidak dapat diubah.'];
            }
        }

        return back(303)->with('tableResult', ['results' => $results]);
    }

    private function result(string $id, string $message): array
    {
        return ['results' => [['id' => $id, 'status' => 'success', 'message' => $message]]];
    }
}
