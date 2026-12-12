<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\ApplicationShell\Domain\UiPreferences;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Core\Modules\ModuleNavigation;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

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
            $navigation = [...$navigation, ...app(ModuleNavigation::class)->for($user)];
            $navigation[] = ['route' => 'access.self', 'label' => 'Akses saya', 'icon' => 'shield', 'group' => 'Akun'];
        }

        return ['preferences' => $preferences?->toArray() ?? [...UiPreferences::DEFAULTS, 'theme' => app(SettingsValues::class)->get('ui.theme'), 'accent' => app(SettingsValues::class)->get('ui.accent')],
            'accents' => UiPreferences::ACCENTS, 'navigation' => $navigation,
            'notifications' => ['unread_count' => $user?->unreadNotifications()->count() ?? 0,
                'recent' => $user ? $user->notifications()->limit(5)->get()->map(fn ($item) => NotificationData::from($item))->all() : []]];
    }
}
