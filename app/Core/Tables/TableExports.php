<?php

namespace App\Core\Tables;

use App\Core\ApplicationShell\Application\Queries\NotificationData;
use App\Core\ApplicationShell\Application\Queries\NotificationTable;
use App\Modules\System\AuditLog\Application\Queries\AuditLogData;
use App\Modules\System\AuditLog\Application\Queries\AuditLogsTable;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\LoginLog\Application\Queries\LoginLogData;
use App\Modules\System\LoginLog\Application\Queries\LoginLogsTable;
use App\Modules\System\UserManagement\Application\Queries\UsersTable;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TableExports
{
    public const MAX_ROWS = 10000;

    public const INLINE_ROWS = 500;

    public const MAX_BYTES = 15728640;

    public function key(string $owner, string $id): string
    {
        return 'nusacore-table-export:'.$owner.':'.$id;
    }

    public function start(User $actor, string $tableId, array $input): string
    {
        abort_unless(in_array($tableId, [TableRegistry::USERS, TableRegistry::NOTIFICATIONS, TableRegistry::LOGIN_LOGS, TableRegistry::AUDIT_LOGS], true), 404);
        $definition = app(TableRegistry::class)->definition($tableId, $actor);
        $this->authorize($actor, $tableId);
        validator($input, ['format' => 'required|in:csv'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES)->validate();
        $state = app(TableState::class)->parse($input, $definition, app(TableSettings::class)->for($actor, $tableId), $actor);
        $count = $this->query($actor, $tableId, $state)->count();
        if ($count > self::MAX_ROWS) {
            throw ValidationException::withMessages(['export' => 'Ekspor maksimal 10.000 baris. Persempit penyaring terlebih dahulu.']);
        }
        $id = (string) Str::ulid();
        Cache::put($this->key($actor->id, $id), ['table_id' => $tableId, 'status' => 'queued', 'expires_at' => now()->addHour()->timestamp], now()->addHour());
        if ($count > self::INLINE_ROWS) {
            BuildTableExport::dispatch($actor->id, $id, $tableId, $state)->onConnection('database')->onQueue('table-exports');
        } else {
            $this->build($actor->id, $id, $tableId, $state);
        }

        return $id;
    }

    public function build(string $owner, string $id, string $tableId, array $state): void
    {
        if (! Str::isUlid($owner) || ! Str::isUlid($id)) {
            return;
        }
        $key = $this->key($owner, $id);
        $metadata = Cache::get($key);
        if (! $metadata || $metadata['status'] === 'ready' || $metadata['expires_at'] <= now()->timestamp) {
            return;
        }
        $path = 'table-exports/'.$owner.'/'.$id.'.csv';
        $stream = null;
        $written = false;
        try {
            $this->safePath($owner, $id);
            $actor = User::findOrFail($owner);
            $definition = app(TableRegistry::class)->definition($tableId, $actor);
            $this->authorize($actor, $tableId);
            $state = app(TableState::class)->parse($state, $definition, app(TableSettings::class)->for($actor, $tableId), $actor);
            $query = $this->query($actor, $tableId, $state);
            if ((clone $query)->count() > self::MAX_ROWS) {
                throw new \RuntimeException('Batas ekspor terlampaui.');
            }
            $labels = array_column($definition->columnsFor($actor), 'label', 'key');
            if ($tableId === TableRegistry::LOGIN_LOGS) {
                $labels['occurred_at'] = 'Waktu (UTC)';
            }
            if ($tableId === TableRegistry::AUDIT_LOGS) {
                $labels['created_at'] = 'Waktu (UTC)';
            }
            $stream = fopen('php://temp/maxmemory:2097152', 'w+');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, array_map(fn ($column) => $labels[$column], $state['columns']), ',', '"', '');
            $count = 0;
            foreach ($query->lazy(200) as $notification) {
                if (++$count > self::MAX_ROWS) {
                    throw new \RuntimeException('Batas ekspor terlampaui.');
                }
                // Izin dapat dicabut ketika pekerjaan berlangsung.
                if ($count === 1 || $count % 200 === 0) {
                    $actor->refresh()->unsetRelation('roles')->unsetRelation('permissions');
                    $this->authorize($actor, $tableId);
                }
                if ($tableId === TableRegistry::USERS) {
                    $data = $notification->only('name', 'email', 'created_at');
                    $data['created_at'] = $notification->created_at?->utc()->toIso8601String();
                    $data['is_active'] = $notification->trashed() ? 'Terhapus' : ($notification->is_active ? 'Aktif' : 'Nonaktif');
                } elseif ($tableId === TableRegistry::AUDIT_LOGS) {
                    $data = app(AuditLogData::class)->for($notification);
                } elseif ($tableId === TableRegistry::LOGIN_LOGS) {
                    $data = app(LoginLogData::class)->for($notification, $actor);
                    $data['outcome'] = $data['outcome_label'];
                } else {
                    $data = NotificationData::from($notification);
                    $data['category'] = ['info' => 'Informasi', 'success' => 'Berhasil', 'warning' => 'Perhatian'][$data['category']];
                    $data['read_at'] = $data['read_at'] ? 'Sudah dibaca' : 'Belum dibaca';
                }
                fputcsv($stream, array_map(fn ($column) => $this->safeCell((string) ($data[$column] ?? '')), $state['columns']), ',', '"', '');
                if (ftell($stream) > self::MAX_BYTES) {
                    throw new \RuntimeException('Batas ukuran ekspor terlampaui.');
                }
            }
            $this->authorize($actor->refresh()->unsetRelation('roles')->unsetRelation('permissions'), $tableId);
            rewind($stream);
            if (! Storage::disk('local')->put($path, $stream, 'private')) {
                throw new \RuntimeException('Penyimpanan ekspor gagal.');
            }
            $written = true;
            $manifest = ['owner' => $owner, 'id' => $id, 'expires_at' => $metadata['expires_at'],
                'sha256' => hash_file('sha256', Storage::disk('local')->path($path))];
            $manifest['signature'] = $this->manifestSignature($manifest);
            if (! Storage::disk('local')->put($path.'.json', json_encode($manifest), 'private')) {
                throw new \RuntimeException('Metadata ekspor gagal disimpan.');
            }
            app(RecordTableAudit::class)->execute($actor, 'tables.exported', 'table_export', $id,
                ['format' => 'csv', 'row_count' => $count, 'columns' => $state['columns']], $tableId);
            Cache::put($key, [...$metadata, 'status' => 'ready', 'columns' => $state['columns'], 'row_count' => $count], $metadata['expires_at'] - now()->timestamp);
        } catch (\Throwable) {
            if ($written) {
                Storage::disk('local')->delete($path);
                Storage::disk('local')->delete($path.'.json');
            }
            Cache::put($key, [...$metadata, 'status' => 'failed'], max(1, $metadata['expires_at'] - now()->timestamp));
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function status(User $actor, mixed $id, ?string $expectedTable = null): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }
        abort_unless(is_string($id) && Str::isUlid($id), 404);
        $metadata = Cache::get($this->key($actor->id, $id));
        abort_if($metadata && $expectedTable !== null && ($metadata['table_id'] ?? TableRegistry::NOTIFICATIONS) !== $expectedTable, 404);
        $this->authorize($actor, $metadata['table_id'] ?? $expectedTable ?? TableRegistry::NOTIFICATIONS);
        if (! $metadata || $metadata['expires_at'] <= now()->timestamp) {
            return ['id' => $id, 'status' => 'expired', 'download_url' => null];
        }

        return ['id' => $id, 'status' => $metadata['status'], 'row_count' => $metadata['row_count'] ?? null,
            'download_url' => $metadata['status'] === 'ready' ? URL::temporarySignedRoute('table-exports.download',
                Carbon::createFromTimestamp($metadata['expires_at']), ['export' => $id]) : null];
    }

    public function authorize(User $actor, string $tableId): void
    {
        // Pekerja yang panjang membaca ulang nilai fitur ketika memeriksa izin.
        app(SettingsValues::class)->forget();
        $registry = app(TableRegistry::class);
        $registry->definition($tableId, $actor);
        Gate::forUser($actor)->authorize('export', $registry->subject($tableId));
    }

    private function query(User $actor, string $tableId, array $state)
    {
        $query = match ($tableId) {
            TableRegistry::AUDIT_LOGS => app(AuditLogsTable::class),
            TableRegistry::LOGIN_LOGS => app(LoginLogsTable::class),
            TableRegistry::NOTIFICATIONS => app(NotificationTable::class),
            TableRegistry::USERS => app(UsersTable::class),
            default => abort(404),
        };

        return $query->query($actor, $state);
    }

    public function safeCell(string $value): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value) || preg_match('/^[\t\r\n]/', $value) ? "'".$value : $value;
    }

    public function manifestSignature(array $manifest): string
    {
        return hash_hmac('sha256', 'NC:table-export:'.$manifest['owner'].'|'.$manifest['id'].'|'.$manifest['expires_at'].'|'.$manifest['sha256'], config('app.key'));
    }

    public function safePath(string $owner, string $id): string
    {
        abort_unless(Str::isUlid($owner) && Str::isUlid($id), 404);
        $disk = Storage::disk('local');
        foreach (['', 'table-exports', 'table-exports/'.$owner, 'table-exports/'.$owner.'/'.$id.'.csv', 'table-exports/'.$owner.'/'.$id.'.csv.json'] as $part) {
            if (is_link(rtrim($disk->path($part), '/\\'))) {
                throw new \RuntimeException('Lokasi ekspor tidak aman.');
            }
        }

        return $disk->path('table-exports/'.$owner.'/'.$id.'.csv');
    }
}
