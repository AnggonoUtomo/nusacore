<?php

namespace Tests\Feature;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Tests\TestCase;

class FortifyAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fortify_really_handles_all_three_session_routes_without_other_features(): void
    {
        foreach (['login' => 'create', 'login.store' => 'store', 'logout' => 'destroy'] as $name => $method) {
            $this->assertSame(AuthenticatedSessionController::class.'@'.$method, Route::getRoutes()->getByName($name)->getActionName());
        }
        $this->assertSame([], config('fortify.features'));
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri();
        foreach (['register', 'forgot-password', 'reset-password', 'two-factor-challenge', 'user/two-factor-authentication', 'user/passkeys', 'user/confirm-password'] as $uri) {
            $this->assertNotContains($uri, $uris->all());
        }
        $this->assertSame(20, $uris->filter(fn ($uri) => str_starts_with($uri, 'api/'))->count());
    }

    public function test_fortify_preserves_bounded_validation_and_rejects_invalid_remember(): void
    {
        foreach ([['email' => ['salah'], 'password' => 'uji'], ['email' => 'salah', 'password' => 'uji'],
            ['email' => 'anggota@example.test', 'password' => str_repeat('x', 1025)],
            ['email' => 'anggota@example.test', 'password' => 'uji', 'remember' => 'tidak-sah']] as $input) {
            $field = is_array($input['email']) || $input['email'] === 'salah' ? 'email' : (isset($input['remember']) ? 'remember' : 'password');
            $this->post('/login', $input)->assertSessionHasErrors($field);
            $this->assertGuest();
        }
        $this->assertSame(0, DB::table('login_logs')->count());
    }

    public function test_login_and_logout_keep_web_redirects_even_for_json_requests(): void
    {
        $user = User::factory()->create(['email' => 'fortify@example.test', 'password' => 'Uji-fortify123!']);
        $this->postJson('/login', ['email' => ' FORTIFY@example.test ', 'password' => 'Uji-fortify123!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->postJson('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame(['success', 'logout'], DB::table('login_logs')->orderBy('occurred_at')->pluck('outcome')->all());
    }

    public function test_ip_limit_spans_different_identifiers_and_block_logs_are_bounded(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => 'uji'.$i.'@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $input = ['email' => 'baru@example.test', 'password' => 'salah'];
        $this->post('/login', $input)->assertStatus(429)->assertHeader('Retry-After');
        $this->post('/login', $input)->assertStatus(429);
        $this->assertSame(1, DB::table('login_logs')->where('outcome', 'blocked')->count());
        $this->assertGuest();
    }
}
