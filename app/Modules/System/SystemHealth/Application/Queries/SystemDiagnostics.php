<?php

namespace App\Modules\System\SystemHealth\Application\Queries;

use App\Modules\System\SystemHealth\Infrastructure\DiagnosticEvidence;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

class SystemDiagnostics
{
    public function snapshot(): array
    {
        // Tidak menerima bypass cache/URL/perintah/path dari klien.
        try {
            return Cache::remember('nusacore:diagnostics:v1:'.hash('sha256', base_path().config('database.connections.pgsql.database').PHP_SAPI), 15, fn () => $this->inspect());
        } catch (Throwable) {
            $report = $this->inspect();
            $report['cache_seconds'] = 0;

            return $report;
        }
    }

    public function inspect(): array
    {
        $checks = [];
        $add = function (string $key, string $name, string $status, string $message, string $advice, array $values = []) use (&$checks): void {
            $checks[] = compact('key', 'name', 'status', 'message', 'advice', 'values');
        };
        $node = null;
        // Web tidak memulai proses OS. CLI doctor dapat memeriksa versi dengan argumen tetap.
        if (app()->runningInConsole()) {
            try {
                $p = Process::timeout(2)->options(['create_new_console' => false])->run(['node', '--version']);
                if ($p->successful() && preg_match('/^v(\d+\.\d+\.\d+)\s*$/', $p->output(), $m)) {
                    $node = $m[1];
                }
            } catch (Throwable) {
            }
        }
        $runtimeOk = version_compare(PHP_VERSION, '8.3', '>=') && collect(['pdo_pgsql', 'mbstring', 'openssl', 'fileinfo', 'dom'])->every(fn ($e) => extension_loaded($e));
        $add('runtime', 'Lingkungan eksekusi', ! $runtimeOk ? 'critical' : ($node && version_compare($node, '22', '>=') ? 'healthy' : 'warning'), 'PHP '.PHP_VERSION.' · Laravel '.Application::VERSION, 'Versi Node.js diperiksa melalui CLI doctor; Web tidak menjalankan perintah OS.', ['PHP' => PHP_VERSION, 'Laravel' => Application::VERSION, 'Node.js' => $node ?? 'Belum terverifikasi']);
        try {
            $db = DB::connection();
            $version = $db->getDriverName() === 'pgsql' ? $db->selectOne('SHOW server_version')->server_version : null;
            $ok = is_string($version) && preg_match('/^\d+(\.\d+){0,2}/', $version, $m);
            $add('database', 'PostgreSQL', $ok ? 'healthy' : 'critical', $ok ? 'Koneksi baca tersedia · versi '.$m[0] : 'Koneksi PostgreSQL belum terverifikasi.', 'Periksa layanan dan konfigurasi koneksi secara privat.');
        } catch (Throwable) {
            $add('database', 'PostgreSQL', 'critical', 'Pemeriksaan koneksi gagal.', 'Periksa layanan dan konfigurasi koneksi secara privat.');
        }
        try {
            $response = Http::connectTimeout(1)->timeout(2)->get(rtrim(config('inertia.ssr.url'), '/').'/health');
            $ok = config('inertia.ssr.enabled') && $response->successful() && $response->json('status') === 'OK';
        } catch (Throwable) {
            $ok = false;
        }
        $add('ssr', 'Perenderan SSR', $ok ? 'healthy' : 'warning', $ok ? 'Layanan merespons pemeriksaan kesehatan.' : 'SSR belum dapat diverifikasi.', 'Periksa bundel dan layanan SSR sesuai panduan; probe tidak memulai ulang layanan.');
        $evidence = app(DiagnosticEvidence::class);
        $queue = $evidence->json('queue-heartbeat');
        $fresh = fn ($t, $age = 180) => is_int($t) && $t <= time() && time() - $t <= $age;
        // Ekspor memang memakai onConnection('database'), terlepas dari koneksi bawaan.
        $queueOk = config('queue.connections.database.driver') === 'database' && ($queue['connection'] ?? null) === 'database' && is_string($queue['queue'] ?? null) && in_array('table-exports', explode(',', $queue['queue']), true) && $fresh($queue['observed_at'] ?? null);
        $add('queue', 'Pekerja antrean', $queueOk ? 'healthy' : 'warning', $queueOk ? 'Sinyal pekerja table-exports masih baru.' : 'Belum ada bukti pekerja table-exports terbaru.', 'Periksa pekerja antrean; antrean kosong tidak membuktikan pekerja aktif.');
        $scheduler = $evidence->scheduler();
        $add('scheduler', 'Penjadwal', $fresh($scheduler) ? 'healthy' : 'warning', $fresh($scheduler) ? 'Sinyal penjadwal masih baru.' : 'Sinyal penjadwal belum tersedia atau kedaluwarsa.', 'Pasang penjadwal OS sesuai panduan dan periksa pelaksanaannya.');
        $paths = [storage_path('app/private'), storage_path('framework/cache'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs'), app()->bootstrapPath('cache')];
        $writable = collect($paths)->every(fn ($p) => is_dir($p) && is_writable($p));
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        $diskKnown = is_float($free) && is_float($total) && $total > 0;
        $low = $diskKnown && ($free < 1073741824 || $free / $total < 0.05);
        $add('storage', 'Penyimpanan', ! $writable ? 'critical' : (! $diskKnown || $low ? 'warning' : 'healthy'), $writable ? 'Izin direktori mendukung penulisan; probe tidak menulis berkas.' : 'Izin direktori belum memenuhi syarat.', 'Periksa izin dan kapasitas; uji tulis/pemulihan memerlukan prosedur terpisah.', ['Ruang bebas' => $diskKnown ? round($free / 1073741824, 1).' GiB' : 'Belum diketahui']);
        try {
            Cache::get('nusacore:diagnostics:read-probe');
            $add('cache', 'Cache aplikasi', 'healthy', 'Pembacaan cache berhasil.', 'Pemeriksaan ini tidak membuktikan penulisan cache.');
        } catch (Throwable) {
            $add('cache', 'Cache aplikasi', 'warning', 'Pembacaan cache belum dapat diverifikasi.', 'Periksa penggerak cache tanpa membagikan kredensial.');
        }
        $backup = $evidence->json('backup-verification');
        $backupOk = ($backup['restore_tested'] ?? false) === true && is_string($backup['backup_sha256'] ?? null) && preg_match('/^[a-f0-9]{64}$/', $backup['backup_sha256'])
            && ($backup['database_fingerprint'] ?? '') === hash('sha256', config('database.connections.pgsql.database')) && $fresh($backup['verified_at'] ?? null, 7 * 86400);
        $add('backup', 'Cadangan terverifikasi', $backupOk ? 'healthy' : 'warning', $backupOk ? 'Bukti operator atas uji pemulihan tersedia.' : 'Belum ada bukti uji pemulihan yang sah dan terbaru.', 'Lakukan uji pemulihan terpisah dan catat bukti privat; jadwal cadangan bukan bukti pemulihan.', ['Terakhir diverifikasi' => $backupOk ? gmdate('c', $backup['verified_at']) : 'Belum diketahui']);
        $securityOk = filled(config('app.key')) && ! config('app.debug') && config('session.http_only') && config('session.encrypt') && in_array(config('session.same_site'), ['lax', 'strict'], true) && config('session.secure') && str_starts_with(config('app.url'), 'https://');
        $add('security', 'Keamanan dasar', $securityOk ? 'healthy' : 'warning', $securityOk ? 'Konfigurasi dasar memenuhi pemeriksaan terbatas.' : 'Konfigurasi perlu ditinjau sebelum produksi.', 'Periksa HTTPS, mode debug, kunci aplikasi dan kuki sesi. Ini bukan audit keamanan menyeluruh.');
        $counts = array_count_values(array_column($checks, 'status'));

        return ['checked_at' => now()->utc()->toIso8601String(), 'cache_seconds' => 15, 'checks' => $checks, 'summary' => ['healthy' => $counts['healthy'] ?? 0, 'warning' => $counts['warning'] ?? 0, 'critical' => $counts['critical'] ?? 0]];
    }
}
