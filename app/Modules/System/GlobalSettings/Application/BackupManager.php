<?php

namespace App\Modules\System\GlobalSettings\Application;

use App\Core\Application\Queries\ApplicationVersion;
use App\Core\Support\ApplicationDataLock;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupArchive;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupFailure;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupStore;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\PostgresBackup;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Throwable;
use ZipArchive;

class BackupManager
{
    public function __construct(public BackupStore $store, private BackupArchive $archive, private PostgresBackup $postgres) {}

    public function schedule(): array
    {
        return $this->store->read('schedule', ['enabled' => false, 'time' => '02:00', 'last_slot' => null]);
    }

    public function workspace(): array
    {
        $heartbeat = $this->store->read('heartbeat');

        return ['application' => config('app.name'), 'timezone' => config('backup.timezone'), 'schedule' => $this->schedule(),
            'worker_active' => time() - ($heartbeat['observed_at'] ?? 0) < 180,
            'archives' => array_slice($this->store->records('archive'), 0, 50),
            'operations' => array_slice($this->store->records('job'), 0, 20),
            'upload_limit_mb' => (int) (min(ini_parse_quantity(ini_get('upload_max_filesize')) ?: PHP_INT_MAX,
                ini_parse_quantity(ini_get('post_max_size')) ?: PHP_INT_MAX, config('backup.max_bytes')) / 1048576)];
    }

    public function audit(?string $actor, string $event, array $details): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor, 'effective_actor_id' => $actor,
            'impersonation_session_id' => null, 'source' => app()->runningInConsole() ? 'console' : 'web', 'module' => 'GlobalSettings', 'event' => 'backups.'.$event,
            'subject_type' => 'backups', 'subject_id' => $details['id'] ?? 'schedule', 'old_values' => '{}', 'new_values' => json_encode($details),
            'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()]);
    }

    public function saveSchedule(User $actor, array $values): void
    {
        $this->store->locked(function () use ($actor, $values): void {
            $schedule = [...$this->schedule(), 'enabled' => $values['enabled'], 'time' => $values['time']];
            $this->audit($actor->id, 'schedule_updated', ['enabled' => $schedule['enabled'], 'time' => $schedule['time']]);
            $this->store->write('schedule', $schedule);
        });
    }

    public function enqueue(User $actor, string $type, ?string $archive = null): string
    {
        return $this->store->locked(function () use ($actor, $type, $archive): string {
            if (collect($this->store->records('job'))->contains(fn ($row) => in_array($row['status'], ['queued', 'running'], true))) {
                throw new BackupFailure('Masih ada operasi menunggu atau berjalan.');
            }
            if ($type === 'restore') {
                $this->findArchive($archive);
            }

            return $this->queue($actor->id, $type, $archive);
        });
    }

    private function queue(?string $actor, string $type, ?string $archive = null): string
    {
        $id = (string) Str::ulid();
        $this->audit($actor, $type.'_requested', ['id' => $id, 'archive' => $archive]);
        $this->store->write('job-'.$id, ['id' => $id, 'type' => $type, 'archive' => $archive, 'actor_id' => $actor,
            'status' => 'queued', 'created_at' => now()->utc()->toIso8601String(), 'finished_at' => null, 'message' => 'Menunggu penjadwal.']);

        return $id;
    }

    public function findArchive(?string $id): array
    {
        if (! is_string($id) || ! Str::isUlid($id)) {
            throw new BackupFailure('Backup tidak ditemukan.');
        }
        $row = $this->store->read('archive-'.$id);
        $path = $this->store->path($id.'.ncb');
        if (($row['id'] ?? null) !== $id || ! is_file($path) || ! hash_equals($row['sha256'], hash_file('sha256', $path))) {
            throw new BackupFailure('Backup tidak ditemukan atau integritasnya berubah.');
        }

        return $row;
    }

    public function import(User $actor, string $path): void
    {
        $this->store->locked(function () use ($actor, $path): void {
            $work = $this->work();
            try {
                $this->unpack($path, $work);
                $id = (string) Str::ulid();
                $this->audit($actor->id, 'imported', ['id' => $id]);
                if (! copy($path, $this->store->path($id.'.ncb'))) {
                    throw new BackupFailure('Arsip belum dapat disimpan.');
                }
                $this->catalog($id, 'import');
            } finally {
                $this->store->cleanWork($work);
            }
        });
    }

    public function tick(): void
    {
        $this->store->locked(function (): void {
            $this->store->write('heartbeat', ['observed_at' => time()]);
            $jobs = array_reverse($this->store->records('job'));
            foreach ($jobs as $job) {
                if ($job['status'] === 'running') {
                    // The global OS lock is free: the previous worker died. Never replay a restore.
                    $job['status'] = 'failed';
                    $job['message'] = 'Proses terhenti. Tinjau cadangan pengaman dan status pemeliharaan sebelum mencoba kembali.';
                    $job['finished_at'] = now()->utc()->toIso8601String();
                    $this->store->write('job-'.$job['id'], $job);

                    return;
                }
            }
            $pending = collect($jobs)->firstWhere('status', 'queued');
            $schedule = $this->schedule();
            $localTime = now(config('backup.timezone'));
            $slot = $localTime->format('Y-m-d');
            if (! $pending && $schedule['enabled'] && $localTime->format('H:i') >= $schedule['time'] && $schedule['last_slot'] !== $slot && ! app()->isDownForMaintenance()) {
                $this->queue(null, 'automatic');
                $schedule['last_slot'] = $slot;
                $this->store->write('schedule', $schedule);
                $pending = collect($this->store->records('job'))->firstWhere('status', 'queued');
            }
            if (! $pending || app()->isDownForMaintenance()) {
                return;
            }
            $job = [...$pending, 'status' => 'running', 'message' => 'Sedang memproses.'];
            $this->store->write('job-'.$job['id'], $job);
            try {
                if ($job['actor_id']) {
                    $actor = User::find($job['actor_id']);
                    if (! $actor || ! AccessRules::system($actor) || ! Gate::forUser($actor)->allows('manageBackups', GlobalSetting::class)) {
                        throw new BackupFailure('Hak akses pemohon sudah tidak tersedia.');
                    }
                }
                if ($job['type'] === 'restore') {
                    $this->restore($job);
                } else {
                    $job['archive'] = $this->create($job['type']);
                }
                $this->audit($job['type'] === 'restore' ? null : $job['actor_id'], $job['type'].'_completed', ['id' => $job['id'], 'archive' => $job['archive']]);
                $job['status'] = 'completed';
                $job['message'] = $job['type'] === 'restore' ? 'Data dipulihkan. Seluruh pengguna perlu masuk kembali.' : 'Backup terenkripsi berhasil dibuat.';
            } catch (Throwable $error) {
                $job['status'] = 'failed';
                $job['message'] = $error instanceof BackupFailure ? $error->getMessage() : 'Operasi gagal. Periksa layanan dan cadangan pengaman; tidak ada pengulangan otomatis.';
                try {
                    $this->audit($job['actor_id'], 'failed', ['id' => $job['id'], 'type' => $job['type']]);
                } catch (Throwable) {
                    // Signed operation history remains available when the database is unavailable.
                }
            }
            $job['finished_at'] = now()->utc()->toIso8601String();
            $this->store->write('job-'.$job['id'], $job);
        });
    }

    private function work(): string
    {
        $path = $this->store->path('work-'.bin2hex(random_bytes(12)));
        mkdir($path, 0700);

        return $path;
    }

    private function media(): string
    {
        if (config('filesystems.disks.media_private.driver') !== 'local' || ! extension_loaded('sodium') || ! extension_loaded('zip')) {
            throw new BackupFailure('Backup memerlukan media lokal serta ekstensi sodium dan zip.');
        }
        $root = config('filesystems.disks.media_private.root');
        if (! is_dir($root)) {
            mkdir($root, 0700, true);
        }
        if (is_link($root)) {
            throw new BackupFailure('Direktori media berupa tautan tidak didukung.');
        }

        return realpath($root);
    }

    private function catalog(string $id, string $kind): void
    {
        $path = $this->store->path($id.'.ncb');
        chmod($path, 0600);
        $this->store->write('archive-'.$id, ['id' => $id, 'kind' => $kind, 'created_at' => now()->utc()->toIso8601String(), 'bytes' => filesize($path), 'sha256' => hash_file('sha256', $path)]);
    }

    public function create(string $kind): string
    {
        $work = $this->work();
        $id = (string) Str::ulid();
        $output = $this->store->path($id.'.ncb');
        try {
            $media = $this->media();
            $this->postgres->dump($work.'/database.dump');
            $zip = new ZipArchive;
            if ($zip->open($work.'/archive.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new BackupFailure('Arsip belum dapat dibuat.');
            }
            $files = ['database.dump' => hash_file('sha256', $work.'/database.dump')];
            $zip->addFile($work.'/database.dump', 'database.dump');
            $bytes = filesize($work.'/database.dump');
            foreach ((new Filesystem)->allFiles($media) as $file) {
                if ($file->isLink()) {
                    throw new BackupFailure('Tautan berkas media tidak didukung.');
                }
                $name = 'media/'.str_replace('\\', '/', $file->getRelativePathname());
                if (! preg_match('~^media/[a-zA-Z0-9_./-]+$~D', $name) || str_contains($name, '..')) {
                    throw new BackupFailure('Nama berkas media tidak didukung.');
                }
                $bytes += $file->getSize();
                if ($bytes > config('backup.max_bytes') || count($files) >= config('backup.max_files') - 1) {
                    throw new BackupFailure('Ukuran backup melampaui batas instalasi.');
                }
                $files[$name] = hash_file('sha256', $file->getPathname());
                $zip->addFile($file->getPathname(), $name);
            }
            $manifest = ['format' => 1, 'application' => config('app.name'), 'version' => app(ApplicationVersion::class)->read(),
                'created_at' => now()->utc()->toIso8601String(), 'files' => $files];
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            if (! $zip->close()) {
                throw new BackupFailure('Arsip belum dapat diselesaikan.');
            }
            $this->archive->encrypt($work.'/archive.zip', $output);
            // Read back authenticated contents before publishing a usable archive.
            $this->unpack($output, $work.'/verify');
            $this->catalog($id, $kind);

            return $id;
        } catch (Throwable $error) {
            if (is_file($output)) {
                unlink($output);
            }
            throw $error;
        } finally {
            $this->store->cleanWork($work);
        }
    }

    private function unpack(string $path, string $work): array
    {
        if (! is_dir($work)) {
            mkdir($work, 0700, true);
        }
        $this->archive->decrypt($path, $work.'/archive.zip');
        $manifest = $this->archive->extract($work.'/archive.zip', $work.'/contents');
        if (($manifest['version'] ?? null) !== app(ApplicationVersion::class)->read() || ($manifest['application'] ?? null) !== config('app.name')) {
            throw new BackupFailure('Versi/skema atau identitas aplikasi backup berbeda. Gunakan kode dan kunci asal arsip.');
        }
        $this->postgres->run('pg_restore', ['--list', $work.'/contents/database.dump']);

        return $manifest;
    }

    private function restore(array $job): void
    {
        $row = $this->findArchive($job['archive']);
        $work = $this->work();
        $maintenance = false;
        $databaseChanged = false;
        $oldMedia = null;
        $mediaMoved = false;
        $safety = null;
        $dataLock = null;
        try {
            $this->unpack($this->store->path($row['id'].'.ncb'), $work);
            $media = $this->media();
            if (config('session.driver') !== 'database') {
                throw new BackupFailure('Restore memerlukan penyimpanan sesi database agar seluruh sesi dapat dicabut.');
            }
            if (config('app.maintenance.driver') !== 'file') {
                throw new BackupFailure('Restore memerlukan penggerak pemeliharaan file agar penanda tidak hilang bersama database.');
            }
            if (app()->isDownForMaintenance()) {
                throw new BackupFailure('Aplikasi sedang dalam pemeliharaan lain.');
            }
            $this->audit($job['actor_id'], 'restore_started', ['id' => $job['id'], 'archive' => $row['id']]);
            Artisan::call('down', ['--retry' => 60]);
            $maintenance = true;
            try {
                $dataLock = app(ApplicationDataLock::class)->acquire(exclusive: true);
            } catch (\RuntimeException) {
                throw new BackupFailure('Permintaan/pekerjaan aktif belum selesai. Restore dibatalkan sebelum penggantian data.');
            }
            $safety = $this->create('safety');
            $this->store->write('recovery', ['job' => $job['id'], 'safety_archive' => $safety, 'started_at' => now()->utc()->toIso8601String()]);
            $oldMedia = dirname($media).'/media-before-'.$job['id'];
            if (is_dir($oldMedia) || ! rename($media, $oldMedia)) {
                throw new BackupFailure('Media aktif belum dapat diamankan.');
            }
            $mediaMoved = true;
            $incoming = $work.'/contents/media';
            if (! is_dir($incoming)) {
                mkdir($incoming, 0700, true);
            }
            if (! (new Filesystem)->copyDirectory($incoming, $media)) {
                throw new BackupFailure('Media backup belum dapat dipasang.');
            }
            $databaseChanged = true;
            $this->postgres->restore($work.'/contents/database.dump');
            DB::table('users')->update(['remember_token' => null]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->audit(null, 'restored', ['id' => $job['id'], 'archive' => $row['id'], 'safety_archive' => $safety]);
            // Keep the old private media directory and safety archive for operator recovery.
            Artisan::call('up');
            $maintenance = false;
        } catch (Throwable $error) {
            $rolledBack = ! $databaseChanged;
            try {
                if ($databaseChanged && $safety) {
                    $rollback = $work.'/rollback';
                    $this->unpack($this->store->path($safety.'.ncb'), $rollback);
                    $this->postgres->restore($rollback.'/contents/database.dump');
                    $rolledBack = true;
                }
                if ($mediaMoved && $oldMedia && is_dir($oldMedia)) {
                    if (is_dir($media)) {
                        if (! rename($media, dirname($media).'/media-failed-'.$job['id'])) {
                            throw new BackupFailure('Media hasil pemulihan belum dapat dipindahkan untuk rollback.');
                        }
                    }
                    if (! rename($oldMedia, $media)) {
                        $rolledBack = false;
                    }
                }
                if ($maintenance && $rolledBack) {
                    Artisan::call('up');
                    $maintenance = false;
                }
            } catch (Throwable) {
                $rolledBack = false;
            }
            if (! $rolledBack) {
                throw new BackupFailure('Pemulihan memerlukan operator. Aplikasi tetap dalam pemeliharaan; gunakan cadangan pengaman pada catatan recovery privat.');
            }
            throw $error;
        } finally {
            app(ApplicationDataLock::class)->release($dataLock);
            $this->store->cleanWork($work);
        }
    }
}
