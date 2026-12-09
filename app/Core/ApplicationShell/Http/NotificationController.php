<?php

namespace App\Core\ApplicationShell\Http;

use App\Core\ApplicationShell\Application\Actions\MarkNotificationsRead;
use App\Core\ApplicationShell\Application\Queries\NotificationData;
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
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000'], ['page.*' => 'Nomor halaman tidak sah.']);
        $page = $request->user()->notifications()->paginate(10);

        return Inertia::render('Account/Notifications', ['notifications' => [
            'data' => $page->getCollection()->map(fn ($item) => NotificationData::from($item))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]]]);
    }

    public function read(Request $request, string $notification, MarkNotificationsRead $action): RedirectResponse
    {
        $action->execute($request->user(), $notification);

        return back(303);
    }

    public function readAll(Request $request, MarkNotificationsRead $action): RedirectResponse
    {
        $action->execute($request->user());

        return back(303);
    }
}
