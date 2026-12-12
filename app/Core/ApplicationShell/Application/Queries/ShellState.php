<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\ApplicationShell\Domain\UiPreferences;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\PersonalAccessToken;

class ShellState
{
    public function for(?User $user): array
    {
        $preferences = $user ? UserPreference::where('user_id', $user->id)->first(['theme', 'accent', 'sidebar_collapsed']) : null;
        $navigation = [];
        if ($user) {
            $navigation = [['route' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'group' => 'Ruang kerja'],
                ['route' => 'profile.show', 'label' => 'Profil saya', 'icon' => 'user', 'group' => 'Akun'],
                ['route' => 'notifications.index', 'label' => 'Notifikasi', 'icon' => 'bell', 'group' => 'Akun']];
            if (Gate::forUser($user)->allows('viewAny', User::class)) {
                $navigation[] = ['route' => 'users.index', 'label' => 'Pengguna', 'icon' => 'users', 'group' => 'Sistem', 'permission' => 'system.users.view'];
            }
            if (Gate::forUser($user)->allows('system.roles.view')) {
                $navigation[] = ['route' => 'roles.index', 'label' => 'Role & permission', 'icon' => 'shield', 'group' => 'Sistem', 'permission' => 'system.roles.view'];
            }
            if (Gate::forUser($user)->allows('system.permissions.view')) {
                $navigation[] = ['route' => 'permissions.index', 'label' => 'Izin', 'icon' => 'key', 'group' => 'Sistem', 'permission' => 'system.permissions.view'];
            }
            if (Gate::forUser($user)->allows('viewAny', PersonalAccessToken::class)) {
                $navigation[] = ['route' => 'tokens.index', 'label' => 'Token API', 'icon' => 'key', 'group' => 'Akun', 'permission' => 'system.tokens.view'];
            }
            if (Gate::forUser($user)->allows('viewAny', GlobalSetting::class)) {
                $navigation[] = ['route' => 'settings.index', 'label' => 'Pengaturan Global', 'icon' => 'settings', 'group' => 'Sistem', 'permission' => 'system.settings.view'];
            }
            if (Gate::forUser($user)->allows('viewAny', LoginLog::class)) {
                $navigation[] = ['route' => 'login-logs.index', 'label' => 'Log Masuk', 'icon' => 'login', 'group' => 'Sistem', 'permission' => 'system.login_logs.view'];
            }
            if (Gate::forUser($user)->allows('viewAny', AuditLog::class)) {
                $navigation[] = ['route' => 'audit-logs.index', 'label' => 'Log Audit', 'icon' => 'audit', 'group' => 'Sistem', 'permission' => 'system.audit.view'];
            }
            $navigation[] = ['route' => 'access.self', 'label' => 'Akses saya', 'icon' => 'shield', 'group' => 'Akun'];
            if (! app(ImpersonationContext::class)->session && Gate::forUser($user)->allows('viewAny', ImpersonationSession::class)) {
                $navigation[] = ['route' => 'impersonation.index', 'label' => 'Impersonasi', 'icon' => 'impersonation', 'group' => 'Sistem', 'permission' => 'system.impersonation.start'];
            }
        }

        return ['preferences' => $preferences?->toArray() ?? [...UiPreferences::DEFAULTS, 'theme' => app(SettingsValues::class)->get('ui.theme'), 'accent' => app(SettingsValues::class)->get('ui.accent')],
            'accents' => UiPreferences::ACCENTS, 'navigation' => $navigation,
            'notifications' => ['unread_count' => $user?->unreadNotifications()->count() ?? 0,
                'recent' => $user ? $user->notifications()->limit(5)->get()->map(fn ($item) => NotificationData::from($item))->all() : []]];
    }
}
