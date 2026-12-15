<?php

namespace Tests\Feature;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const OLD_PASSWORD = 'Old-Test-Password1!';

    private const NEW_PASSWORD = 'New-Test-Password2!';

    private function payload(array $changes = []): array
    {
        return [...['current_password' => self::OLD_PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD], ...$changes];
    }

    public function test_guest_cannot_change_password_and_wrong_current_password_preserves_credentials(): void
    {
        $this->patch('/account/password', $this->payload())->assertRedirect('/login');
        $user = User::factory()->create(['password' => self::OLD_PASSWORD]);
        $this->actingAs($user)->from('/account/profile')->patch('/account/password', $this->payload(['current_password' => 'Wrong-Password1!']))->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('audit_logs', ['event' => 'identity.password_changed', 'actor_id' => $user->id]);
    }

    public function test_password_policy_confirmation_and_password_reuse_are_enforced(): void
    {
        $this->actingAs(User::factory()->create(['password' => self::OLD_PASSWORD]));
        foreach ([['password' => 'weak', 'password_confirmation' => 'weak'], ['password_confirmation' => 'Mismatch-Password1!'], ['password' => self::OLD_PASSWORD, 'password_confirmation' => self::OLD_PASSWORD], ['password' => str_repeat('A', 73).'1!', 'password_confirmation' => str_repeat('A', 73).'1!']] as $changes) {
            $this->patch('/account/password', $this->payload($changes))->assertSessionHasErrors('password');
        }
    }

    public function test_password_change_revokes_other_sessions_remember_cookie_and_tokens_without_leaking_passwords(): void
    {
        $user = User::factory()->create(['password' => self::OLD_PASSWORD]);
        config(['session.driver' => 'database']);
        $remember = $user->remember_token;
        $otherSession = 'other-device-'.bin2hex(random_bytes(8));
        $user->createToken('old-session-token', ['profile:read']);
        DB::table('sessions')->insert(['id' => $otherSession, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($user)->from('/account/profile')->patch('/account/password', $this->payload())->assertRedirect('/account/profile');
        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertFalse(Hash::check(self::OLD_PASSWORD, $user->password));
        $this->assertNotSame($remember, $user->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => $otherSession]);
        $audit = DB::table('audit_logs')->where('event', 'identity.password_changed')->where('actor_id', $user->id)->first();
        $this->assertNotNull($audit);
        $encoded = json_encode($audit);
        $this->assertStringNotContainsString(self::OLD_PASSWORD, $encoded);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $encoded);
        $this->get('/account/profile')->assertOk();
    }

    public function test_current_password_endpoint_is_rate_limited(): void
    {
        $this->actingAs(User::factory()->create(['password' => self::OLD_PASSWORD]));
        for ($i = 0; $i < 5; $i++) {
            $this->patch('/account/password', $this->payload(['current_password' => 'Wrong-Password1!']))->assertSessionHasErrors('current_password');
        }
        $this->patch('/account/password', $this->payload())->assertStatus(429);
    }
}
