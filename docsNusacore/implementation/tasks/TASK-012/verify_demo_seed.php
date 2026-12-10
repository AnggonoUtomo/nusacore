<?php

use Database\Seeders\ActivityDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$app = require dirname(__DIR__, 4).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local') || DB::selectOne('select current_database() as name')->name !== 'nusacore') {
    throw new RuntimeException('Target verifikasi pengisi demo tidak sesuai.');
}
if (is_file(__DIR__.'/SEED_VERIFICATION.json')) {
    throw new RuntimeException('Pengisi demo telah diverifikasi. Jangan mengulang tanpa kebutuhan baru.');
}
$snapshot = static function (): array {
    $rows = [];
    foreach (['users', 'user_preferences', 'notifications', 'audit_logs', 'login_logs', 'personal_access_tokens'] as $table) {
        $rows[$table] = hash('sha256', json_encode(DB::table($table)->orderBy('id')->get()));
    }
    $rows['environment'] = hash_file('sha256', base_path('.env'));

    return $rows;
};
$before = $snapshot();
foreach ([1, 2] as $iteration) {
    Artisan::call('db:seed', ['--class' => ActivityDemoSeeder::class, '--force' => true]);
    if ($before !== $snapshot()) {
        throw new RuntimeException('Data terlindung berubah saat pengisi izin demo.');
    }
}
file_put_contents(__DIR__.'/SEED_VERIFICATION.json', json_encode(['hasil' => 'LULUS', 'pengulangan' => 2,
    'pengguna_preferensi_notifikasi_audit_login_token_dan_env_tetap' => true,
    'jumlah_izin_audit' => DB::table('permissions')->where('name', 'system.audit.view')->count(),
    'audit_palsu_ditambahkan' => false], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Pengisi izin lokal idempoten; data terlindung tetap dan tidak ada audit palsu.\n";
