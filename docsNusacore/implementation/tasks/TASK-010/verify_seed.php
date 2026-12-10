<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || DB::selectOne('select current_database() as name')->name !== 'nusacore') {
    throw new RuntimeException('Target verifikasi harus lokal nusacore.');
}
$protected = ['users', 'user_preferences', 'notifications', 'audit_logs', 'login_logs', 'personal_access_tokens', 'media'];
$fingerprint = fn ($table) => hash('sha256', DB::table($table)->orderBy('id')->get()->toJson());
$before = array_combine($protected, array_map($fingerprint, $protected));
$counts = [];
foreach (['migrations', 'users', 'roles', 'permissions', 'notifications', 'saved_table_views', 'audit_logs', 'login_logs', 'personal_access_tokens', 'media'] as $table) {
    $counts[$table] = DB::table($table)->count();
}
$code = Artisan::call('db:seed', ['--class' => 'TableDemoSeeder', '--force' => true]);
$after = array_combine($protected, array_map($fingerprint, $protected));
if ($code !== 0 || $before !== $after) {
    throw new RuntimeException('Pengulangan pengisi data mengubah data yang harus dipertahankan.');
}
$result = ['hasil' => 'LULUS', 'data_setelah_pengisian_pertama' => $counts, 'pengisian_kedua_tidak_mengubah_data' => true,
    'catatan' => 'Fingerprint hanya dibandingkan di memori; hash kata sandi/isi log tidak disimpan pada bukti.'];
file_put_contents(__DIR__.'/SEED_VERIFICATION.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Pengisi data kedua idempoten; kredensial, preferensi, notifikasi dan log tetap.\n";
