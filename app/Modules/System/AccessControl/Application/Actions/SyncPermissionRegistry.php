<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissionRegistry
{
    public function execute(bool $dryRun = false): array
    {
        return DB::transaction(function () use ($dryRun): array {
            if (! $dryRun) {
                Role::where('name', 'super-admin')->where('guard_name', 'web')->lockForUpdate()->first();
            }
            $declared = array_keys(app(PermissionRegistry::class)->definitions());
            $existing = Permission::where('guard_name', 'web')->pluck('name')->all();
            $new = array_values(array_diff($declared, $existing));
            $legacy = array_values(array_diff($existing, $declared));
            if (! $dryRun && $new) {
                foreach ($new as $name) {
                    Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                }
                app(RecordAccessAudit::class)->execute(null, 'permissions.synced', null, [], ['added' => $new, 'legacy_count' => count($legacy)], 'console');
                DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
            }

            return ['added' => $new, 'legacy' => $legacy, 'dry_run' => $dryRun];
        });
    }
}
