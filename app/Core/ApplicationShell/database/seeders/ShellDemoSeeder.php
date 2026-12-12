<?php

namespace App\Core\ApplicationShell\Database\Seeders;

use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class ShellDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Data kerangka demo hanya boleh diisi pada lingkungan lokal atau pengujian.');
        }
        DB::transaction(function (): void {
            $user = User::where('email', 'demo@nusacore.test')->lockForUpdate()->firstOrFail();
            if (! $user->is_active || ! $user->hasRole('pengguna-demo')) {
                throw new LogicException('Akun demo tidak sah; tidak ada perubahan.');
            }
            UserPreference::firstOrCreate(['user_id' => $user->id]);
            if (! $user->notifications()->where('type', WorkspaceNotice::class)->exists()) {
                $user->notify(new WorkspaceNotice('Selamat datang di NusaCore', 'Ruang kerja Anda sudah tersedia. Atur tema dan warna melalui tombol tampilan di bilah atas.', 'success'));
                $user->notify(new WorkspaceNotice('Jaga akses integrasi Anda', 'Gunakan kemampuan token seperlunya dan cabut token yang tidak lagi digunakan.'));
            }
        });
    }
}
