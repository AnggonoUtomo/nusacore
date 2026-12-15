<?php

namespace App\Modules\System\Identity\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse;

class SessionLoginResponse implements LoginResponse
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route($request->user()->needsEmailVerification() ? 'verification.notice' : 'dashboard');
    }
}
