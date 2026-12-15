<?php

namespace App\Modules\System\Identity\Http\Web;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Identity\Domain\PasswordRules;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordController
{
    public function update(Request $request): RedirectResponse
    {
        abort_if(app(ImpersonationContext::class)->session, 403);
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:1024', 'current_password:web'],
            'password' => [...PasswordRules::rules(), 'confirmed', 'different:current_password'],
        ], ['current_password.current_password' => 'Kata sandi saat ini tidak cocok.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.different' => 'Gunakan kata sandi yang berbeda dari sebelumnya.', 'password.regex' => 'Gunakan huruf besar, huruf kecil, angka dan simbol.',
            'password.min' => 'Kata sandi minimal 12 karakter.', 'password.max' => 'Kata sandi maksimal 72 karakter.', 'required' => 'Kolom ini wajib diisi.']);
        $user = DB::transaction(function () use ($request, $data): User {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->is_active && ! $user->trashed(), 403);
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak cocok.']);
            }
            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            $tokens = $user->tokens()->delete();
            $sessions = 0;
            if (config('session.driver') === 'database') {
                $sessions = DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $user->id, 'effective_actor_id' => $user->id, 'impersonation_session_id' => null,
                'source' => 'web', 'module' => 'Identity', 'event' => 'identity.password_changed', 'subject_type' => 'user', 'subject_id' => $user->id,
                'old_values' => null, 'new_values' => json_encode(['sessions_revoked' => $sessions, 'tokens_revoked' => $tokens]), 'context' => json_encode(['critical' => true]), 'created_at' => now()]);

            return $user;
        });
        Auth::guard('web')->setUser($user);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return to_route('profile.show', [], 303);
    }
}
