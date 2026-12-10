<?php

// Operasi lokal satu kali yang disetujui pengguna; tidak mengeluarkan nilai rahasia.
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$evidence = __DIR__.'/ROTATION_OPERATION.json';
$envPath = base_path('.env');
$initial = null;
$envChanged = false;
$committed = false;
$stage = 'prasyarat';
$removedSessions = [];
try {
    if (($argv[1] ?? '') !== '--execute-approved-local-rotation' || file_exists($evidence)
        || ! $app->environment('local') || ! in_array(config('session.driver'), ['database', 'file'], true)
        || DB::selectOne('select current_database() as name')->name !== 'nusacore'
        || $app->configurationIsCached()) {
        throw new RuntimeException('Prasyarat operasi lokal tidak terpenuhi.');
    }
    $initial = file_get_contents($envPath);
    $stage = 'konfigurasi_dan_akun';
    $values = Dotenv::parse($initial);
    $oldPassword = $values['NUSACORE_DEMO_PASSWORD'] ?? '';
    $user = User::where('email', 'demo@nusacore.test')->sole();
    if (! $user->is_active || strlen($oldPassword) < 12 || ! Hash::check($oldPassword, $user->password)) {
        throw new RuntimeException('Prasyarat akun demo tidak terpenuhi.');
    }
    $newPassword = bin2hex(random_bytes(24));
    $stage = 'batas_perubahan';
    $updated = preg_replace('/^NUSACORE_DEMO_PASSWORD=[^\r\n]*/m', 'NUSACORE_DEMO_PASSWORD='.$newPassword, $initial, -1, $count);
    if ($count !== 1 || preg_replace('/^NUSACORE_DEMO_PASSWORD=[^\r\n]*/m', '', $updated)
        !== preg_replace('/^NUSACORE_DEMO_PASSWORD=[^\r\n]*/m', '', $initial)) {
        throw new RuntimeException('Perubahan konfigurasi keluar dari cakupan.');
    }
    $oldRemember = $user->remember_token;
    $sessionFiles = [];
    $sessionRoot = realpath(storage_path('framework/sessions'));
    if (config('session.driver') === 'file') {
        if (! $sessionRoot || realpath(config('session.files')) !== $sessionRoot || config('session.serialization') !== 'json') {
            throw new RuntimeException('Lokasi atau format sesi di luar cakupan.');
        }
        foreach (new DirectoryIterator($sessionRoot) as $file) {
            if (! $file->isFile() || $file->isLink() || ! preg_match('/^[A-Za-z0-9]{40}$/D', $file->getFilename())) {
                continue;
            }
            $store = clone app('session')->driver();
            $store->setId($file->getFilename());
            $store->start();
            if ($store->get(Auth::guard('web')->getName()) === $user->id) {
                $sessionFiles[$file->getRealPath()] = file_get_contents($file->getRealPath());
            }
        }
    }
    $before = config('session.driver') === 'database' ? DB::table('sessions')->where('user_id', $user->id)->count() : count($sessionFiles);
    $stage = 'transaksi';
    DB::transaction(function () use ($user, $newPassword, $envPath, $updated, &$envChanged, $sessionFiles, $sessionRoot, &$removedSessions): void {
        $user->forceFill(['password' => $newPassword, 'remember_token' => Str::random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            foreach ($sessionFiles as $path => $contents) {
                if (is_link($path) || dirname(realpath($path) ?: '') !== $sessionRoot || file_get_contents($path) !== $contents || ! unlink($path)) {
                    throw new RuntimeException('Sesi berubah atau lokasi tidak aman; operasi dibatalkan.');
                }
                $removedSessions[$path] = $contents;
            }
        }
        DB::table('audit_logs')->insert([
            'id' => (string) Str::ulid(), 'actor_id' => $user->id, 'effective_actor_id' => $user->id,
            'impersonation_session_id' => null, 'source' => 'cli', 'module' => 'Identity',
            'event' => 'identity.demo_password_rotated', 'subject_type' => 'user', 'subject_id' => $user->id,
            'old_values' => null, 'new_values' => null,
            'context' => json_encode(['critical' => true, 'reason' => 'Tindak lanjut lokal TASK-009 yang disetujui pengguna']),
            'created_at' => now(),
        ]);
        $envChanged = true;
        if (file_put_contents($envPath, $updated, LOCK_EX) !== strlen($updated) || file_get_contents($envPath) !== $updated) {
            throw new RuntimeException('Penyimpanan konfigurasi gagal.');
        }
    });
    $committed = true;
    $stage = 'verifikasi_dan_bukti';
    $user->refresh();
    $result = [
        'hasil' => 'LULUS', 'akun' => 'demo@nusacore.test',
        'kata_sandi_lama_ditolak_hash' => ! Hash::check($oldPassword, $user->password),
        'kata_sandi_baru_sesuai_hash' => Hash::check($newPassword, $user->password),
        'remember_token_diganti' => $oldRemember !== $user->remember_token,
        'penggerak_sesi' => config('session.driver'),
        'sesi_demo_sebelum' => $before,
        'sesi_demo_lama_tersisa' => config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $user->id)->count()
            : count(array_filter(array_keys($sessionFiles), 'file_exists')),
        'konfigurasi_lain_tetap' => true, 'audit_kritis_ditambahkan' => true,
        'log_lama_dipertahankan' => true, 'nilai_rahasia_dicetak' => false,
    ];
    file_put_contents($evidence, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    echo "Rotasi demo lokal selesai; bukti hanya memuat boolean dan jumlah.\n";
} catch (Throwable $exception) {
    if ($envChanged && ! $committed && $initial !== null) {
        file_put_contents($envPath, $initial, LOCK_EX);
    }
    if (! $committed) {
        foreach ($removedSessions as $path => $contents) {
            if (! file_exists($path) && ! is_link($path) && realpath(dirname($path)) === $sessionRoot) {
                file_put_contents($path, $contents, LOCK_EX);
            }
        }
    }
    // Pesan/jejak pengecualian tidak dicetak karena dapat memuat data operasi.
    file_put_contents(__DIR__.'/ROTATION_FAILURE.json', json_encode(['fase' => $stage, 'jenis_galat' => get_class($exception), 'transaksi_selesai' => $committed], JSON_PRETTY_PRINT)."\n");
    fwrite(STDERR, "Operasi dihentikan. Periksa prasyarat lokal dan keselarasan konfigurasi secara privat.\n");
    exit(1);
}
