<?php

namespace App\Modules\System\GlobalSettings\Infrastructure\Backup;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class PostgresBackup
{
    public const EPHEMERAL = ['sessions', 'personal_access_tokens', 'password_reset_tokens', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks'];

    public function binary(string $name): string
    {
        $suffix = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
        $candidates = [];
        if (config('backup.postgres_bin')) {
            $candidates[] = rtrim(config('backup.postgres_bin'), '/\\').'/'.$name.$suffix;
        }
        $found = (new ExecutableFinder)->find($name);
        if ($found) {
            $candidates[] = $found;
        }
        // Laragon installs PHP and PostgreSQL beneath the same bin directory.
        // Under mod_php PHP_BINARY is Apache, while extension_dir still identifies PHP.
        $roots = array_unique([dirname(PHP_BINARY, 3), dirname(ini_get('extension_dir'), 3)]);
        foreach ($roots as $root) {
            foreach (glob($root.'/postgresql/*/bin/'.$name.$suffix) ?: [] as $candidate) {
                $candidates[] = $candidate;
            }
        }
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        throw new BackupFailure('pg_dump/pg_restore tidak ditemukan. Atur BACKUP_POSTGRES_BIN pada instalasi ini.');
    }

    public function run(string $binary, array $arguments): string
    {
        $db = DB::connection()->getConfig();
        if (($db['driver'] ?? null) !== 'pgsql') {
            throw new BackupFailure('Backup ini memerlukan PostgreSQL.');
        }
        $env = ['PGHOST' => (string) $db['host'], 'PGPORT' => (string) $db['port'], 'PGDATABASE' => (string) $db['database'],
            'PGUSER' => (string) $db['username'], 'PGPASSWORD' => (string) $db['password'], 'PGSSLMODE' => $db['sslmode'] ?? 'prefer', 'PGAPPNAME' => 'nusacore-backup'];
        $process = new Process([$this->binary($binary), ...$arguments], base_path(), $env, null, 900);
        $process->setOptions(['create_new_console' => false]);
        $process->run();
        if (! $process->isSuccessful()) {
            // Native stderr may contain connection secrets or private SQL. Never expose it.
            throw new BackupFailure('Operasi PostgreSQL gagal; periksa kecocokan versi, izin dan ruang penyimpanan.');
        }

        return $process->getOutput();
    }

    public function dump(string $path): void
    {
        $this->run('pg_dump', ['--format=custom', '--no-owner', '--no-privileges', '--no-password', '--file='.$path,
            ...array_map(fn ($table) => '--exclude-table-data=public.'.$table, self::EPHEMERAL)]);
    }

    public function restore(string $path): void
    {
        $database = DB::connection()->getConfig('database');
        DB::disconnect();
        $this->run('pg_restore', ['--dbname='.$database, '--single-transaction', '--clean', '--if-exists', '--no-owner', '--no-privileges', '--no-password', $path]);
        DB::purge();
    }
}
