<?php

namespace App\Modules\System\Identity\Infrastructure;

use Illuminate\Auth\EloquentUserProvider;

class ActiveUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $user = parent::retrieveById($identifier);

        return $user?->is_active ? $user : null;
    }

    public function retrieveByToken($identifier, $token)
    {
        $user = parent::retrieveByToken($identifier, $token);

        return $user?->is_active ? $user : null;
    }
}
