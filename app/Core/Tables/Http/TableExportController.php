<?php

namespace App\Core\Tables\Http;

use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TableExportController
{
    public function store(Request $request, string $table, TableExports $exports): RedirectResponse
    {
        $id = $exports->start($request->user(), $table, $request->all());
        $query = $request->only(['search', 'sort', 'direction', 'per_page', 'page', 'columns', 'filters', 'view']);

        return to_route(app(TableRegistry::class)->indexRoute($table), [...$query, 'export' => $id], 303);
    }

    public function download(Request $request, string $export, TableExports $exports): BinaryFileResponse
    {
        $status = $exports->status($request->user(), $export);
        abort_unless($status && $status['status'] === 'ready', 404);
        $metadata = Cache::get($exports->key($request->user()->id, $export));
        $definition = app(TableRegistry::class)->definition($metadata['table_id'] ?? TableRegistry::NOTIFICATIONS, $request->user());
        abort_unless(array_diff($metadata['columns'], array_column($definition->columnsFor($request->user()), 'key')) === [], 403);
        $path = 'table-exports/'.$request->user()->id.'/'.$export.'.csv';
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->download($exports->safePath($request->user()->id, $export), (match ($metadata['table_id'] ?? '') {
            TableRegistry::AUDIT_LOGS => 'log-audit-', TableRegistry::USERS => 'pengguna-', TableRegistry::LOGIN_LOGS => 'log-masuk-', default => 'notifikasi-'
        }).now()->format('Ymd').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
