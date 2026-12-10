<?php

namespace App\Modules\System\UserManagement\Application\Queries;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class UserData
{
    public function avatarId(User $user): ?int
    {
        $user->loadMissing('media');
        $media = $user->media->filter(fn ($media) => $media->collection_name === 'avatar' && ! $media->getCustomProperty('retired_at'))->sortByDesc('id')->first();

        return $media?->id;
    }

    public function version(User $user): string
    {
        return hash('sha256', json_encode([$user->id, $user->name, $user->email, $user->is_active, (string) $user->updated_at, (string) $user->deleted_at, $this->avatarId($user)]));
    }

    public function avatarUrl(User $user): ?string
    {
        $id = $this->avatarId($user);

        return $id && $user->is_active && ! $user->trashed() ? route('users.avatar', ['user' => $user->id, 'media' => $id]) : null;
    }

    public function for(User $user, ?User $actor = null, bool $web = false): array
    {
        $data = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'is_active' => $user->is_active,
            'created_at' => $user->created_at?->utc()->toIso8601String(), 'updated_at' => $user->updated_at?->utc()->toIso8601String(),
            'deleted_at' => $user->deleted_at?->utc()->toIso8601String(), 'version' => $this->version($user)];
        if ($web && $actor) {
            $data['avatar_url'] = $this->avatarUrl($user);
            $data['can'] = collect(['update', 'delete', 'restore'])->mapWithKeys(fn ($ability) => [$ability => Gate::forUser($actor)->allows($ability, $user)])->all();
            $data['can']['assign_roles'] = Gate::forUser($actor)->allows('access.assignRoles', $user);
        }

        return $data;
    }
}
