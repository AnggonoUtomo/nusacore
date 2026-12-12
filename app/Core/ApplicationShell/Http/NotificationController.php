<?php

namespace App\Core\ApplicationShell\Http;

use App\Core\ApplicationShell\Application\Actions\BulkReadNotifications;
use App\Core\ApplicationShell\Application\Actions\MarkNotificationsRead;
use App\Core\ApplicationShell\Application\Queries\NotificationTable;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DatabaseNotification::class);

        return Inertia::render('System/Account/Notifications', [
            'table' => fn () => app(NotificationTable::class)->for($request),
            'tableResult' => fn () => $request->session()->get('tableResult'),
            'tableExport' => fn () => app(TableExports::class)->status($request->user(), $request->query('export'), TableRegistry::NOTIFICATIONS),
        ]);
    }

    public function bulkRead(Request $request, BulkReadNotifications $action): RedirectResponse
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|ulid|distinct'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);

        return back(303)->with('tableResult', $action->execute($request->user(), $data['ids']));
    }

    public function read(Request $request, string $notification, MarkNotificationsRead $action): RedirectResponse
    {
        $wasUnread = $request->user()->unreadNotifications()->whereKey($notification)->exists();
        $action->execute($request->user(), $notification);

        return back(303)->with('tableResult', ['results' => [['id' => $notification,
            'status' => $wasUnread ? 'success' : 'unchanged', 'message' => $wasUnread ? 'Ditandai dibaca.' : 'Sudah dibaca.']]]);
    }

    public function readAll(Request $request, MarkNotificationsRead $action): RedirectResponse
    {
        $action->execute($request->user());

        return back(303);
    }
}
