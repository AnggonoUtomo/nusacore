<?php

namespace App\Modules\System\Identity\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse;

class SessionLogoutResponse implements LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        Inertia::clearHistory();

        return redirect()->route('login');
    }
}
