<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\Tables\TableRegistry;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class UiAuthorization
{
    /** @return list<string> */
    public function for(?User $actor): array
    {
        if (! $actor || ! $actor->is_active || $actor->trashed()) {
            return [];
        }

        // Daftar eksplisit mengikuti modul tersedia; registri lengkap tetap VS-015.
        $permissions = TableRegistry::PERMISSIONS;
        $impersonation = require app_path('Modules/System/Impersonation/module.php');
        if ($impersonation['enabled']) {
            $permissions = [...$permissions, ...$impersonation['permissions']];
        }
        $access = require app_path('Modules/System/AccessControl/module.php');
        if ($access['enabled']) {
            $permissions = [...$permissions, ...$access['permissions']];
        }
        $settings = require app_path('Modules/System/GlobalSettings/module.php');
        if ($settings['enabled']) {
            $permissions = [...$permissions, ...$settings['permissions']];
        }
        $login = require app_path('Modules/System/LoginLog/module.php');
        if ($login['enabled']) {
            $permissions = [...$permissions, ...$login['permissions']];
        }
        $users = require app_path('Modules/System/UserManagement/module.php');
        if ($users['enabled']) {
            $permissions = [...$permissions, ...$users['permissions']];
        }
        $audit = require app_path('Modules/System/AuditLog/module.php');
        if ($audit['enabled']) {
            $permissions = [...$permissions, ...$audit['permissions']];
        }
        $identity = require app_path('Modules/System/Identity/module.php');
        if ($identity['enabled'] && Route::has('tokens.index')) {
            $permissions = [...$permissions, ...$identity['permissions']];
        }

        $context = app(ImpersonationContext::class);

        return collect($permissions)->unique()->filter(fn (string $permission) => (! $context->session || ($permission !== 'system.tokens.view' && (str_ends_with($permission, '.view') || str_ends_with($permission, '.view_sensitive') || ($permission === 'system.notifications.bulk_read' && $context->writableNotifications())))) && Gate::forUser($actor)->allows($permission)
                && match ($permission) {
                    'system.impersonation.start' => Gate::forUser($actor)->allows('viewAny', ImpersonationSession::class),
                    'system.audit.view' => Gate::forUser($actor)->allows('viewAny', AuditLog::class),
                    'system.audit.export' => Gate::forUser($actor)->allows('export', AuditLog::class),
                    'system.login_logs.view' => Gate::forUser($actor)->allows('viewAny', LoginLog::class),
                    'system.login_logs.view_sensitive' => Gate::forUser($actor)->allows('viewSensitive', LoginLog::class),
                    'system.login_logs.export' => Gate::forUser($actor)->allows('export', LoginLog::class),
                    'system.users.export' => Gate::forUser($actor)->allows('export', User::class),
                    'system.notifications.export' => Gate::forUser($actor)->allows('export', DatabaseNotification::class),
                    'system.settings.view' => Gate::forUser($actor)->allows('viewAny', GlobalSetting::class),
                    'system.features.update' => Gate::forUser($actor)->allows('updateFeatures', GlobalSetting::class),
                    'system.settings.update' => Gate::forUser($actor)->allows('update', GlobalSetting::class),
                    default => true,
                })
            ->sort()->values()->all();
    }
}
