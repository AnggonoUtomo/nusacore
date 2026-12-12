<?php

namespace Tests\Feature;

use App\Modules\System\Identity\Database\Seeders\IdentityPermissionSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_is_available_without_public_registration(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Auth/Login'));
        $this->get('/register')->assertNotFound();
        $this->get('/sanctum/csrf-cookie')->assertNotFound();
    }

    public function test_security_headers_bind_assets_to_a_fresh_nonce_and_enable_hsts_on_https(): void
    {
        $response = $this->get('https://nusacore.test/login')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $policy);
        preg_match("/nonce-([^']+)/", $policy, $match);
        $this->assertNotEmpty($match[1]);
        $response->assertSee('content="'.$match[1].'"', false);
        $this->get('http://nusacore.test/login')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_csp_allows_only_the_loopback_vite_development_origin_in_local_environment(): void
    {
        $this->app->instance('env', 'local');
        $original = Vite::hotFile();
        $temporary = tempnam(sys_get_temp_dir(), 'nusacore-hot-');
        try {
            Vite::useHotFile($temporary);
            file_put_contents($temporary, 'http://localhost:5173');
            $policy = $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');
            $this->assertStringContainsString('http://localhost:5173', $policy);
            $this->assertStringContainsString('ws://localhost:5173', $policy);
            $this->assertStringNotContainsString('unsafe-inline', $policy);
            file_put_contents($temporary, 'http://example.test:5173');
            $this->assertStringNotContainsString('example.test', $this->get('/login')->assertOk()->headers->get('Content-Security-Policy'));
        } finally {
            Vite::useHotFile($original);
            unlink($temporary);
        }
    }

    public function test_successful_login_normalizes_email_rotates_session_and_records_safe_outcome(): void
    {
        $user = User::factory()->create(['email' => 'anggota@example.test', 'password' => 'Rahasia-aman123!']);
        $this->get('/login');
        $oldSession = session()->getId();
        $oldCsrf = session()->token();
        $this->post('/login', ['email' => ' ANGGOTA@example.test ', 'password' => 'Rahasia-aman123!', 'remember' => true])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertNotSame($oldCsrf, session()->token());
        $this->assertNotNull($user->fresh()->last_login_at);
        $log = DB::table('login_logs')->latest('occurred_at')->first();
        $this->assertSame('success', $log->outcome);
        $this->assertStringNotContainsString('anggota@example.test', $log->identifier_masked);
        $this->assertStringNotContainsString('Rahasia-', json_encode($log));
        $this->assertSame('127.0.0.0', $log->ip_address);
    }

    public function test_failed_unknown_inactive_and_deleted_accounts_have_the_same_error(): void
    {
        User::factory()->create(['email' => 'inactive@example.test', 'is_active' => false, 'password' => 'Rahasia-aman123!']);
        $deleted = User::factory()->create(['email' => 'deleted@example.test', 'password' => 'Rahasia-aman123!']);
        $deleted->delete();
        foreach (['unknown@example.test', 'inactive@example.test', 'deleted@example.test'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'Rahasia-aman123!'])->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
            $this->assertGuest();
        }
        $this->assertSame(3, DB::table('login_logs')->where('outcome', 'failure')->count());
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'limited@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'limited@example.test', 'password' => 'salah'])->assertStatus(429);
        $this->assertDatabaseHas('login_logs', ['outcome' => 'blocked']);
    }

    public function test_logout_invalidates_session_and_account_deactivation_rejects_existing_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_web_token_is_flashed_once_and_metadata_never_contains_secret(): void
    {
        $this->seed(IdentityPermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo(['system.tokens.view', 'system.tokens.create', 'system.tokens.revoke']);
        $response = $this->actingAs($user)->post('/account/tokens', ['name' => 'Integrasi pribadi', 'abilities' => ['profile:read'], 'expires_at' => now()->addDays(7)->toIso8601String()]);
        $response->assertRedirect('/account/tokens');
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'token.created', 'actor_id' => $user->id, 'effective_actor_id' => $user->id]);
        $this->get('/account/tokens')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Account/Tokens')->has('tokens.data', 1)->missing('tokens.data.0.token'));
    }

    public function test_remember_cookie_is_bounded_and_session_provider_rejects_disabled_or_deleted_accounts(): void
    {
        $user = User::factory()->create(['password' => 'Rahasia-aman123!']);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'Rahasia-aman123!', 'remember' => true]);
        $rememberName = Auth::guard('web')->getRecallerName();
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === $rememberName);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertEqualsWithDelta(14 * 86400, $cookie->getExpiresTime() - time(), 5);
        $user->forceFill(['is_active' => false])->save();
        $this->assertNull(Auth::guard('web')->getProvider()->retrieveById($user->id));
        $this->assertNull(Auth::guard('web')->getProvider()->retrieveByToken($user->id, $user->fresh()->getRememberToken()));
        $user->delete();
        $this->assertNull(Auth::guard('web')->getProvider()->retrieveById($user->id));
    }

    public function test_web_token_operations_require_permission_and_other_owner_is_hidden(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account/tokens')->assertForbidden();
        $this->post('/account/tokens', ['name' => 'Ditolak'])->assertForbidden();
        $this->seed(IdentityPermissionSeeder::class);
        $user->givePermissionTo(['system.tokens.view', 'system.tokens.create', 'system.tokens.revoke']);
        $other = User::factory()->create()->createToken('Privat', ['profile:read'], now()->addDay());
        $this->delete('/account/tokens/'.$other->accessToken->id)->assertNotFound();
        $this->assertNotNull($other->accessToken->fresh());
    }
}
