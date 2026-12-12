<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Hanya salinan DB baru milik tugas. Jangan menerima nama tujuan dari argumen.
$source = DB::connection();
$config = config('database.connections.pgsql');
$target = 'nusacore_task021_restore_'.strtolower((string) Str::ulid());
if ($source->getDriverName() !== 'pgsql' || ! preg_match('/^nusacore_task021_restore_[0-9a-z]{26}$/', $target) || in_array($target, [$source->getDatabaseName(), 'nusacore_testing'], true)) {
    throw new RuntimeException('Tujuan pemulihan tidak aman.');
}
$private = realpath(storage_path('app/private'));
$folder = $private.DIRECTORY_SEPARATOR.'task021-recovery-'.strtolower((string) Str::ulid());
if (! $private || ! mkdir($folder, 0700) || ! str_starts_with(realpath($folder), $private.DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('Direktori privat tidak aman.');
}
$dump = $folder.'/database.dump';
$pg = 'C:/laragon/bin/postgresql/postgresql-14.5-1/bin/';
$common = ['--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'], '--no-password'];
$run = function (array $args) use ($config): void {
    $result = Process::timeout(90)->env(['PGPASSWORD' => $config['password']])->options(['create_new_console' => false])->run($args);
    if (! $result->successful()) {
        throw new RuntimeException('Perintah PostgreSQL gagal; periksa lokal secara privat. Keluaran mentah tidak dicatat.');
    }
};
$fingerprint = function ($db): array {
    $result = [];
    foreach ($db->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename") as $entry) {
        $table = str_replace('"', '""', $entry->tablename);
        $digest = hash_init('sha256');
        $count = 0;
        foreach ($db->cursor('SELECT row_to_json(t)::text AS row FROM "'.$table.'" t ORDER BY row_to_json(t)::text COLLATE "C"') as $row) {
            hash_update($digest, $row->row."\n");
            $count++;
        }
        $result[$entry->tablename] = ['count' => $count, 'sha256' => hash_final($digest)];
    }

    return $result;
};
$created = false;
$report = ['status' => 'FAILED', 'source_database_fingerprint' => hash('sha256', $source->getDatabaseName()), 'target_database' => $target, 'private_folder' => basename($folder)];
try {
    $source->beginTransaction();
    $source->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
    $snapshot = $source->selectOne('SELECT pg_export_snapshot() AS snapshot')->snapshot;
    $before = $fingerprint($source);
    $run(array_merge([$pg.'pg_dump.exe'], $common, ['--format=custom', '--no-owner', '--no-acl', '--snapshot='.$snapshot, '--file='.$dump, $source->getDatabaseName()]));
    $source->rollBack();
    $report['backup_sha256'] = hash_file('sha256', $dump);
    $report['backup_bytes'] = filesize($dump);
    $source->statement('CREATE DATABASE "'.$target.'" TEMPLATE template0');
    $created = true;
    $run(array_merge([$pg.'pg_restore.exe'], $common, ['--exit-on-error', '--single-transaction', '--no-owner', '--no-acl', '--dbname='.$target, $dump]));
    $config['database'] = $target;
    $config['url'] = null;
    config(['database.connections.task021_restore' => $config]);
    $restored = DB::connection('task021_restore');
    $after = $fingerprint($restored);
    if ($before !== $after) {
        throw new RuntimeException('Sidik tabel hasil pemulihan berbeda.');
    }
    $report['tables'] = $before;
    $mediaRoot = realpath(config('filesystems.disks.media_private.root'));
    if (! $mediaRoot) {
        throw new RuntimeException('Penyimpanan media privat tidak tersedia.');
    }
    mkdir($folder.'/media', 0700);
    mkdir($folder.'/restored-media', 0700);
    $mediaHashes = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isLink() || ! str_starts_with($file->getRealPath(), $mediaRoot.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Media melintasi batas penyimpanan.');
        }
        if (! $file->isFile()) {
            continue;
        }
        $relative = substr($file->getPathname(), strlen($mediaRoot) + 1);
        foreach (['media', 'restored-media'] as $location) {
            $dest = $folder.'/'.$location.'/'.$relative;
            if (! is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0700, true);
            }
            $copySource = $location === 'media' ? $file->getPathname() : $folder.'/media/'.$relative;
            if (! copy($copySource, $dest) || hash_file('sha256', $file->getPathname()) !== hash_file('sha256', $dest)) {
                throw new RuntimeException('Pemulihan berkas media gagal.');
            }
        }
        $mediaHashes[$relative] = hash_file('sha256', $file->getPathname());
    }
    $references = 0;
    foreach ($restored->table('media')->get() as $media) {
        if ($media->disk !== 'media_private' || ! is_file($folder.'/restored-media/'.$media->uuid.'/'.$media->file_name)) {
            throw new RuntimeException('Referensi media hasil pemulihan tidak ditemukan.');
        }
        $references++;
    }
    $report['media'] = ['files' => count($mediaHashes), 'references' => $references, 'manifest_sha256' => hash('sha256', json_encode($mediaHashes)), 'all_copies_match' => true];
    file_put_contents($folder.'/media-sha256.json', json_encode($mediaHashes, JSON_PRETTY_PRINT));
    $report['status'] = 'PASS';
    $report['verified_at'] = time();
} catch (Throwable $e) {
    $report['error'] = 'Verifikasi gagal; bukti privat dipertahankan. Tidak ada pemulihan pada DB sumber.';
} finally {
    if ($source->transactionLevel() > 0) {
        $source->rollBack();
    }
    DB::purge('task021_restore');
    if ($created) {
        // Nama dibuat lokal, divalidasi di atas, dan DB memang dibuat sesi ini.
        $source->statement('DROP DATABASE "'.$target.'"');
        $report['temporary_database_removed'] = true;
    }
    $report['temporary_database_absent'] = ! (bool) $source->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$target]);
    file_put_contents(__DIR__.'/BACKUP_RESTORE.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
    echo json_encode(['status' => $report['status'], 'tables' => count($report['tables'] ?? []), 'media' => $report['media'] ?? null, 'temporary_database_absent' => $report['temporary_database_absent']])."\n";
}
exit($report['status'] === 'PASS' ? 0 : 1);
