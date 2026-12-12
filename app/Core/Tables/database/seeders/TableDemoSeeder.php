<?php

namespace App\Core\Tables\Database\Seeders;

use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Core\Tables\TableRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TableDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Data tabel demo hanya boleh diisi pada lingkungan lokal atau pengujian.');
        }
        $this->call(TablePermissionSeeder::class);
        DB::transaction(function (): void {
            $user = User::where('email', 'demo@nusacore.test')->lockForUpdate()->firstOrFail();
            if (! $user->is_active || ! $user->hasRole('pengguna-demo')) {
                throw new \LogicException('Akun demo tidak sah.');
            }
            $user->roles()->where('name', 'pengguna-demo')->firstOrFail()->givePermissionTo(TableRegistry::PERMISSIONS);
            $titles = ['Jadwal pemeriksaan ruang kerja', 'Panduan keamanan akun diperbarui', 'Pemeliharaan layanan akhir pekan',
                'Ringkasan aktivitas tersedia', 'Pembaruan panduan integrasi', 'Pemeriksaan akses berkala',
                'Informasi layanan organisasi', 'Dokumen panduan siap dibaca'];
            for ($index = 1; $index <= 24; $index++) {
                $key = 'tables-v1-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT);
                if ($user->notifications()->where('data->demo_key', $key)->exists()) {
                    continue;
                }
                $category = ['info', 'success', 'warning'][($index - 1) % 3];
                $user->notifications()->create([
                    'id' => (string) Str::ulid(), 'type' => WorkspaceNotice::class,
                    'data' => ['title' => $titles[($index - 1) % count($titles)].' — '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                        'message' => 'Informasi untuk tim operasional. Silakan tinjau pembaruan ini dan koordinasikan tindak lanjut dengan penanggung jawab ruang kerja.',
                        'category' => $category, 'demo_key' => $key],
                    'read_at' => $index % 3 === 0 ? now()->subDays($index) : null,
                    'created_at' => now()->subDays($index), 'updated_at' => now()->subDays($index),
                ]);
            }
        });
    }
}
