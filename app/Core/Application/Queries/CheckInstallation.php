<?php

namespace App\Core\Application\Queries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

class CheckInstallation
{
    /** @return list<array{name: string, status: string, message: string}> */
    public function __invoke(): array
    {
        $results = [];
        $add = static function (string $name, bool $ok, string $success, string $failure, bool $warning = false) use (&$results): void {
            $results[] = ['name' => $name, 'status' => $ok ? 'healthy' : ($warning ? 'warning' : 'critical'), 'message' => $ok ? $success : $failure];
        };

        $add('PHP', version_compare(PHP_VERSION, '8.3', '>='), 'Versi PHP memenuhi persyaratan.', 'PHP minimal 8.3 diperlukan.');
        try {
            $node = Process::timeout(3)->run(['node', '--version']);
            $ok = $node->successful() && preg_match('/^v(\d+)\./', trim($node->output()), $version) && (int) $version[1] >= 22;
        } catch (Throwable) {
            $ok = false;
        }
        $add('Node.js', $ok, 'Versi Node.js memenuhi persyaratan SSR.', 'Node.js minimal 22 diperlukan untuk SSR.');
        $extensions = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pcre', 'pdo', 'pdo_pgsql', 'session', 'tokenizer', 'xml'];
        $add('Ekstensi', collect($extensions)->every(fn ($name) => extension_loaded($name)), 'Ekstensi PHP tersedia.', 'Lengkapi ekstensi PHP yang disyaratkan.');
        $add('Kunci aplikasi', filled(config('app.key')), 'Kunci aplikasi tersedia.', 'Kunci aplikasi belum tersedia; buat hanya untuk pemasangan baru.');
        $paths = [storage_path('app/private'), storage_path('framework/cache'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs'), app()->bootstrapPath('cache')];
        $add('Penyimpanan', collect($paths)->every(fn ($path) => is_dir($path) && is_writable($path)), 'Direktori penyimpanan dapat ditulis.', 'Periksa izin direktori penyimpanan.');

        try {
            $db = DB::connection();
            $ok = $db->getDriverName() === 'pgsql' && (int) $db->selectOne('SELECT 1 AS ready')->ready === 1;
        } catch (Throwable) {
            $ok = false;
        }
        $add('PostgreSQL', $ok, 'Koneksi PostgreSQL tersedia.', 'Koneksi PostgreSQL gagal; periksa konfigurasi lokal tanpa membagikan rahasia.');

        try {
            $manifest = json_decode(file_get_contents(base_path('nusacore.json')), true, flags: JSON_THROW_ON_ERROR);
            $ok = ($manifest['product'] ?? null) === 'NusaCore'
                && isset($manifest['version'], $manifest['blueprint_version'], $manifest['schema_version']);
        } catch (Throwable) {
            $ok = false;
        }
        $add('Manifest', $ok, 'Metadata versi tersedia.', 'Manifest versi tidak tersedia atau tidak valid.');

        try {
            $response = Http::connectTimeout(1)->timeout(2)->get(rtrim(config('inertia.ssr.url'), '/').'/health');
            $ok = $response->successful() && $response->json('status') === 'OK';
        } catch (Throwable) {
            $ok = false;
        }
        $add('SSR', $ok, 'Layanan perenderan sisi server merespons.', 'SSR belum dapat diverifikasi; bangun bundel dan jalankan layanan.', true);

        $heartbeat = storage_path('app/private/scheduler-heartbeat');
        $ok = is_file($heartbeat) && time() - filemtime($heartbeat) <= 180;
        $add('Penjadwal', $ok, 'Sinyal penjadwal masih baru.', 'Belum ada sinyal penjadwal terbaru; jalankan penjadwal sesuai panduan.', true);

        return $results;
    }
}
