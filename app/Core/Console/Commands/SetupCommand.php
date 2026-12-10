<?php

namespace App\Core\Console\Commands;

use App\Core\Application\Queries\CheckInstallation;
use App\Modules\System\UserManagement\Application\Actions\CreateFirstAdministrator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Throwable;

class SetupCommand extends Command
{
    protected $signature = 'nusacore:setup {--check : Periksa prasyarat tanpa mengubah sistem}';

    protected $description = 'Memeriksa dan menyiapkan fondasi NusaCore dengan konfirmasi.';

    public function handle(CheckInstallation $check, CreateFirstAdministrator $createAdmin): int
    {
        if (! $this->option('check') && ! $this->input->isInteractive()) {
            $this->error('Gunakan --check untuk pemeriksaan tanpa interaksi. Pemasangan memerlukan konfirmasi.');

            return self::FAILURE;
        }

        $this->info('Pemeriksaan pemasangan NusaCore');
        $results = $check();
        $labels = ['healthy' => 'Sehat', 'warning' => 'Peringatan', 'critical' => 'Kritis'];
        $this->table(['Tahap', 'Status', 'Keterangan'], array_map(fn ($item) => [$item['name'], $labels[$item['status']], $item['message']], $results));
        $critical = collect($results)->contains('status', 'critical');

        if ($this->option('check')) {
            $this->line('Tidak ada perubahan berkas atau basis data.');

            return $critical ? self::FAILURE : self::SUCCESS;
        }

        if ($this->laravel->isProduction()) {
            $this->error('Pemasangan produksi memerlukan prosedur pemeliharaan dan cadangan terverifikasi. Tidak ada perubahan.');

            return self::FAILURE;
        }

        if ($critical) {
            $this->error('Perbaiki tahap kritis sebelum melanjutkan. Tidak ada perubahan.');

            return self::FAILURE;
        }

        if (! $this->confirm('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', false)) {
            $this->line('Pemasangan dibatalkan. Tidak ada perubahan.');

            return self::SUCCESS;
        }

        try {
            if ($this->callSilently('migrate', ['--force' => true]) !== self::SUCCESS) {
                $this->error('Tahap migrasi gagal. Periksa tahap terakhir; jangan mereset basis data.');

                return self::FAILURE;
            }

            (new DatabaseSeeder)->run();
            $this->info('Tahap migrasi dan peran awal selesai.');

            if ($createAdmin->exists()) {
                $this->info('Administrator valid sudah tersedia; akun tidak diubah.');

                return self::SUCCESS;
            }

            if (! $this->confirm('Buat administrator pertama?', false)) {
                $this->warn('Migrasi selesai. Pembuatan administrator belum dilakukan; jalankan ulang saat siap.');

                return self::SUCCESS;
            }

            $input = [
                'name' => (string) $this->ask('Nama administrator'),
                'email' => (string) $this->ask('Email administrator'),
                'password' => (string) $this->secret('Kata sandi minimal 12 karakter, huruf besar/kecil, angka, dan simbol'),
            ];

            $user = $createAdmin($input);
            unset($input);
            $this->info($user ? 'Administrator pertama berhasil dibuat.' : 'Administrator valid sudah tersedia; akun tidak diubah.');

            return self::SUCCESS;
        } catch (ValidationException) {
            $this->error('Data administrator belum valid. Periksa nama, email unik, dan kekuatan kata sandi. Jalankan ulang untuk melanjutkan.');
        } catch (Throwable) {
            $this->error('Pemasangan belum selesai. Periksa konfigurasi dan tahap terakhir; rincian rahasia tidak ditampilkan.');
        }

        return self::FAILURE;
    }
}
