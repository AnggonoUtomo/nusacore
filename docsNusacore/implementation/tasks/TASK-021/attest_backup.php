<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$report = json_decode(file_get_contents(__DIR__.'/BACKUP_RESTORE.json'), true, flags: JSON_THROW_ON_ERROR);
if ($report['status'] !== 'PASS' || ! $report['temporary_database_absent'] || ! $report['media']['all_copies_match']) {
    throw new RuntimeException('Bukti pemulihan belum lengkap.');
}
$name = $report['private_folder'];
if (! preg_match('/^task021-recovery-[a-z0-9]{26}$/', $name)) {
    throw new RuntimeException('Lokasi bukti privat ditolak.');
}
$private = realpath(storage_path('app/private'));
$folder = realpath($private.DIRECTORY_SEPARATOR.$name);
if (! $folder || ! str_starts_with($folder, $private.DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('Lokasi bukti melewati batas privat.');
}
$dump = $folder.'/database.dump';
if (hash_file('sha256', $dump) !== $report['backup_sha256']) {
    throw new RuntimeException('Arsip berubah setelah verifikasi.');
}
$encrypted = Crypt::encryptString(file_get_contents($dump));
$path = $folder.'/database.dump.enc';
if (file_put_contents($path, $encrypted, LOCK_EX) === false || hash('sha256', Crypt::decryptString(file_get_contents($path))) !== $report['backup_sha256']) {
    throw new RuntimeException('Salinan terenkripsi gagal diverifikasi.');
}
// Hanya dump sementara buatan tugas yang dihapus sesudah enkripsi terverifikasi.
unlink($dump);
$evidence = ['restore_tested' => true, 'backup_sha256' => $report['backup_sha256'], 'database_fingerprint' => $report['source_database_fingerprint'], 'verified_at' => $report['verified_at'], 'scope' => 'DB lokal 23 tabel dan media privat; bukan penerapan produksi', 'media_manifest_sha256' => $report['media']['manifest_sha256']];
file_put_contents(storage_path('app/private/backup-verification.json'), json_encode($evidence, JSON_PRETTY_PRINT), LOCK_EX);
$report['archive_encryption'] = ['format' => 'Laravel Crypt encryptString', 'verified_roundtrip' => true, 'plain_database_dump_removed' => ! is_file($dump), 'encrypted_archive_sha256' => hash_file('sha256', $path)];
file_put_contents(__DIR__.'/BACKUP_RESTORE.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "Arsip basis data terenkripsi diverifikasi; bukti kesehatan ditulis sesudah pemulihan DB/media lulus.\n";
