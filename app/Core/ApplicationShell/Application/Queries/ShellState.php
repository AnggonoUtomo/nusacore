<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\ApplicationShell\Domain\UiPreferences;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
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
            if (Gate::forUser($user)->allows('viewAny', PersonalAccessToken::class)) {
                $navigation[] = ['route' => 'tokens.index', 'label' => 'Token API', 'icon' => 'key', 'group' => 'Akun', 'permission' => 'system.tokens.view'];
            }
        }

        return ['preferences' => $preferences?->toArray() ?? UiPreferences::DEFAULTS,
            'accents' => UiPreferences::ACCENTS, 'navigation' => $navigation,
            'notifications' => ['unread_count' => $user?->unreadNotifications()->count() ?? 0,
                'recent' => $user ? $user->notifications()->limit(5)->get()->map(fn ($item) => NotificationData::from($item))->all() : []]];
    }
}
