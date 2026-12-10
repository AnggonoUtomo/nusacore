<?php

use App\Core\Tables\BuildTableExport;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || DB::selectOne('select current_database() as name')->name !== 'nusacore') {
    throw new RuntimeException('Target verifikasi harus lokal nusacore.');
}
$actor = User::where('email', 'demo@nusacore.test')->sole();
$exports = app(TableExports::class);
$evidencePath = __DIR__.'/'.(in_array('--auto', $argv, true) ? 'QUEUE_AUTO_VERIFICATION.json' : (in_array('--ui', $argv, true) ? 'QUEUE_UI_VERIFICATION.json' : 'QUEUE_VERIFICATION.json'));
if (($argv[1] ?? '') === '--prepare') {
    if (DB::table('jobs')->where('queue', 'table-exports')->exists()) {
        throw new RuntimeException('Antrean ekspor harus kosong sebelum pembuktian terisolasi.');
    }
    $id = (string) Str::ulid();
    $definition = app(TableRegistry::class)->definition(TableRegistry::NOTIFICATIONS, $actor);
    $state = app(TableState::class)->parse([], $definition, app(TableSettings::class)->for($actor, $definition->id), $actor);
    Cache::put($exports->key($actor->id, $id), ['status' => 'queued', 'expires_at' => now()->addHour()->timestamp], now()->addHour());
    BuildTableExport::dispatch($actor->id, $id, $definition->id, $state)->onConnection('database')->onQueue('table-exports');
    $job = DB::table('jobs')->where('queue', 'table-exports')->sole();
    $command = json_decode($job->payload, true)['data']['command'];
    $evidence = ['export_id' => $id, 'job_basis_data_tersimpan' => true, 'payload_terenkripsi' => ! str_starts_with($command, 'O:'),
        'catatan' => '26 notifikasi lokal dipakai untuk membuktikan transport/pekerja nyata. Cabang >500 baris diuji dengan 501 baris pada basis data testing.'];
    file_put_contents($evidencePath, json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    echo "Satu pekerjaan ekspor terenkripsi disiapkan pada antrean table-exports.\n";
} elseif (($argv[1] ?? '') === '--finish') {
    $evidence = json_decode(file_get_contents($evidencePath), true);
    $id = $evidence['export_id'];
    $status = $exports->status($actor, $id);
    $path = 'table-exports/'.$actor->id.'/'.$id.'.csv';
    if ($status['status'] !== 'ready' || $status['row_count'] !== $actor->notifications()->count()
        || DB::table('jobs')->where('queue', 'table-exports')->exists() || ! Storage::disk('local')->exists($path)) {
        throw new RuntimeException('Pekerja belum menghasilkan ekspor lengkap.');
    }
    $evidence += ['hasil' => 'LULUS', 'pekerja_basis_data_nyata' => true, 'row_count' => $status['row_count'],
        'antrean_kembali_kosong' => true, 'audit_dipertahankan' => DB::table('audit_logs')->where('subject_id', $id)->where('event', 'tables.exported')->exists()];
    $manifest = json_decode(Storage::disk('local')->get($path.'.json'), true);
    if ($manifest['id'] !== $id || $manifest['owner'] !== $actor->id || ! hash_equals($exports->manifestSignature($manifest), $manifest['signature'])) {
        throw new RuntimeException('Bukti kepemilikan artefak uji tidak sesuai.');
    }
    // Hanya dua berkas ekspor uji yang baru dibuat, bukan data/notifikasi/log.
    $exports->safePath($actor->id, $id);
    Storage::disk('local')->delete([$path, $path.'.json']);
    Cache::forget($exports->key($actor->id, $id));
    $evidence['artefak_uji_privat_dibersihkan'] = true;
    file_put_contents($evidencePath, json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    echo "Pekerja nyata menghasilkan CSV lengkap; artefak uji dibersihkan dan audit tetap.\n";
} else {
    throw new RuntimeException('Pilih --prepare atau --finish.');
}
