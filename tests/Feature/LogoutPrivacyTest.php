<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class LogoutPrivacyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_logout_invalidates_old_session_csrf_and_clears_inertia_history(): void
    {
        $user = User::factory()->create(['password' => 'Uji-keluar123!']);
        $this->post('/login', ['email' => $user->email, 'password' => 'Uji-keluar123!'])->assertRedirect('/dashboard');
        $oldSession = session()->getId();
        $oldCsrf = session()->token();
        $this->withCookie(config('session.cookie'), $oldSession)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertNotSame($oldCsrf, session()->token());
        $this->assertTrue(session()->getHandler()->read($oldSession) === '', 'Penyimpanan sesi lama harus kosong.');
        $this->get('/login', ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/'))])->assertOk()->assertJsonPath('clearHistory', true);
        $this->app['auth']->forgetGuards();
        $this->withCookie(config('session.cookie'), $oldSession)->get('/dashboard')->assertRedirect('/login');
    }

    public function test_private_web_responses_cannot_be_stored_as_http_cache(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['/dashboard', '/account/profile', '/account/notifications'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('Pragma', 'no-cache')->assertHeader('Expires', '0');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        }
    }

    public function test_https_uses_native_encryption_and_http_uses_private_memory_history(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('https://localhost/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/'))])->assertOk()->assertJsonPath('encryptHistory', true);
        $this->get('http://localhost/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/'))])->assertOk()->assertJsonMissingPath('encryptHistory');
    }
}
