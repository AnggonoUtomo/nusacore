<?php

use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || DB::selectOne('select current_database() as name')->name !== 'nusacore') {
    throw new RuntimeException('Target harus nusacore lokal.');
}
$user = User::where('email', 'demo@nusacore.test')->sole();
$evidencePath = __DIR__.'/BROWSER_FIXTURE.json';
if (($argv[1] ?? '') === '--prepare') {
    if (file_exists($evidencePath)) {
        throw new RuntimeException('Tinjau perlengkapan uji sebelumnya; jangan menimpanya.');
    }
    $ids = [];
    for ($i = 1; $i <= 2; $i++) {
        $id = (string) Str::ulid();
        $user->notifications()->create(['id' => $id, 'type' => WorkspaceNotice::class, 'data' => [
            'title' => 'Pemeriksaan tindakan pilihan '.$i, 'message' => 'Pemberitahuan sementara untuk pemeriksaan antarmuka. Akan dibersihkan setelah pengujian.',
            'category' => 'info', 'demo_key' => 'task010-browser-bulk'], 'read_at' => null]);
        $ids[] = $id;
    }
    file_put_contents($evidencePath, json_encode(['ids' => $ids, 'total' => $user->notifications()->count(), 'dibersihkan' => false], JSON_PRETTY_PRINT)."\n");
    echo "Dua notifikasi sementara disiapkan tanpa mengubah status notifikasi lama.\n";
} elseif (($argv[1] ?? '') === '--cleanup') {
    $evidence = json_decode(file_get_contents($evidencePath), true);
    $query = $user->notifications()->whereKey($evidence['ids'])->where('data->demo_key', 'task010-browser-bulk');
    if ($query->count() !== 2 || $query->whereNull('read_at')->exists()) {
        throw new RuntimeException('Kepemilikan/penyelesaian perlengkapan uji belum sesuai.');
    }
    $user->notifications()->whereKey($evidence['ids'])->where('data->demo_key', 'task010-browser-bulk')->delete();
    $evidence['dibersihkan'] = true;
    $evidence['notifikasi_setelah_pembersihan'] = $user->notifications()->count();
    $evidence['audit_mutasi_tersimpan'] = DB::table('audit_logs')->whereIn('subject_id', $evidence['ids'])->where('event', 'notifications.marked_read')->count();
    file_put_contents($evidencePath, json_encode($evidence, JSON_PRETTY_PRINT)."\n");
    echo "Hanya dua notifikasi sementara dibersihkan; audit tetap tersedia.\n";
} else {
    throw new RuntimeException('Pilih --prepare atau --cleanup.');
}
