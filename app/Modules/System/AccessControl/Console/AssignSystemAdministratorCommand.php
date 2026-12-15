<?php

namespace App\Modules\System\AccessControl\Console;

use App\Modules\System\AccessControl\Application\Actions\EnsureSystemRoles;
use App\Modules\System\AccessControl\Application\Actions\RecordAccessAudit;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class AssignSystemAdministratorCommand extends Command
{
    protected $signature = 'nusacore:super-system {email : Email akun developer yang sudah ada} {--confirm : Konfirmasi penetapan hak developer untuk akun ini}';

    protected $description = 'Menambahkan peran developer pada satu akun aktif tanpa mengganti peran atau kata sandi.';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (! $this->option('confirm')) {
            $this->error('Penetapan hak developer memerlukan --confirm dan persetujuan pemilik aplikasi. Tidak ada perubahan.');

            return self::FAILURE;
        }
        try {
            DB::transaction(function () use ($email): void {
                $target = User::whereRaw('LOWER(email) = ?', [$email])->sole();
                if (! $target->is_active) {
                    throw new \RuntimeException('Akun nonaktif.');
                }
                app(EnsureSystemRoles::class)->execute();
                AccessRules::lockAdministrators();
                $target = User::whereKey($target->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
                if ($target->hasRole(AccessRules::SYSTEM, 'web')) {
                    return;
                }
                $before = $target->roles->pluck('id')->sort()->values()->all();
                $target->assignRole(AccessRules::SYSTEM);
                $after = $target->unsetRelation('roles')->roles->pluck('id')->sort()->values()->all();
                app(RecordAccessAudit::class)->execute(null, 'roles.assigned', $target->id, ['role_ids' => $before], ['role_ids' => $after], 'console');
            });
            $this->info('Peran developer tersedia pada akun yang dipilih; peran lain dan kata sandi tetap.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Penetapan gagal. Pastikan akun tersedia, aktif, dan audit dapat disimpan. Tidak ada perubahan transaksi.');

            return self::FAILURE;
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
