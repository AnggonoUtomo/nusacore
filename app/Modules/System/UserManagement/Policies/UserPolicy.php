<?php

namespace App\Modules\System\UserManagement\Policies;

use App\Core\Features\FeatureRegistry;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class UserPolicy
{
    public const PERMISSIONS = ['system.users.view', 'system.users.create', 'system.users.update', 'system.users.delete', 'system.users.restore', 'system.users.export', 'system.users.bulk_update'];

    private function allowed(User $actor, string $ability): bool
    {
        return $actor->is_active && ! $actor->trashed() && $actor->can('system.users.'.$ability);
    }

    public function viewAny(User $actor): bool
    {
        return $this->allowed($actor, 'view');
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $this->allowed($actor, 'create');
    }

    public function update(User $actor, User $target): bool
    {
        return ! $target->trashed() && AccessRules::managesAccount($actor, $target) && $this->allowed($actor, 'update');
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && ! $target->trashed() && AccessRules::managesAccount($actor, $target) && $this->allowed($actor, 'delete');
    }

    public function restore(User $actor, User $target): bool
    {
        return $target->trashed() && AccessRules::managesAccount($actor, $target) && $this->allowed($actor, 'restore');
    }

    public function export(User $actor): bool
    {
        return app(FeatureRegistry::class)->enabled('users.export') && $this->viewAny($actor) && $this->allowed($actor, 'export');
    }

    public function bulkUpdate(User $actor): bool
    {
        return $this->viewAny($actor) && $this->allowed($actor, 'update') && $this->allowed($actor, 'bulk_update');
    }

    public function updateProfile(User $actor, User $target): bool
    {
        return $actor->id === $target->id && $actor->is_active && ! $actor->trashed();
    }

    public function viewMedia(User $actor, User $target): bool
    {
        return $this->updateProfile($actor, $target) || $this->view($actor, $target);
    }

    public function updateMedia(User $actor, User $target): bool
    {
        return $this->updateProfile($actor, $target) || $this->update($actor, $target);
    }
}
