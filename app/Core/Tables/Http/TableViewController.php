<?php

namespace App\Core\Tables\Http;

use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TableViewController
{
    public function store(Request $request, string $table, SavedTableViews $views): RedirectResponse
    {
        $view = $views->save($request->user(), $table, $request->all());

        return to_route(app(TableRegistry::class)->indexRoute($table), ['view' => $view->id], 303);
    }

    public function update(Request $request, string $table, string $view, SavedTableViews $views): RedirectResponse
    {
        $saved = $views->save($request->user(), $table, $request->all(), $view);

        return to_route(app(TableRegistry::class)->indexRoute($table), ['view' => $saved->id], 303);
    }

    public function destroy(Request $request, string $table, string $view, SavedTableViews $views): RedirectResponse
    {
        $views->owned($request->user(), $table, $view)->delete();

        return to_route(app(TableRegistry::class)->indexRoute($table), ['reset' => 1], 303);
    }
}
