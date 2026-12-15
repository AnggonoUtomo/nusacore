<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Application\ConfiguredMail;
use App\Modules\System\GlobalSettings\Application\EmailSettings;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\MailSetting;
use App\Modules\System\Identity\Mail\AccountActivationMail;
use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AccountVerificationTest extends TestCase
{
    use DatabaseTransactions;

    private function pending(): User
    {
        return User::factory()->unverified()->create(['email_verification_required' => true]);
    }

    private function link(User $user, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $user->id, 'hash' => sha1($user->email)]);
    }

    public function test_new_account_is_enrolled_and_receives_email_without_locking_existing_accounts(): void
    {
        Mail::fake();
        MailSetting::create(['id' => 1, 'payload' => [...app(EmailSettings::class)->configuration(), 'activation_enabled' => true]]);
        $existing = User::factory()->unverified()->create();
        $this->actingAs($existing)->get('/dashboard')->assertOk();
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'super-system', 'guard_name' => 'web']));
        $created = app(MutateUser::class)->execute($admin, 'create', ['name' => 'Activation Example', 'email' => 'activation-example@example.test', 'password' => 'Initial-Test-Password1!']);
        $this->assertTrue($created->needsEmailVerification());
        Mail::assertSent(AccountActivationMail::class, fn ($mail) => $mail->hasTo($created->email));
        $this->flushSession();
        $this->actingAs($created)->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/account/profile')->assertRedirect('/email/verify');
    }

    public function test_signed_link_verifies_current_email_only_and_is_idempotent(): void
    {
        $user = $this->pending();
        $link = $this->link($user);
        $this->actingAs($user)->get($link)->assertRedirect('/dashboard');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get($link)->assertRedirect('/dashboard');
        $this->assertDatabaseCount('mail_settings', 0);
        $this->get('/dashboard')->assertOk();
        $this->assertSame(1, DB::table('audit_logs')->where('actor_id', $user->id)->where('event', 'identity.email_verified')->count());
    }

    public function test_expired_tampered_wrong_account_and_stale_email_links_cannot_activate(): void
    {
        $user = $this->pending();
        $this->actingAs($user)->get($this->link($user, -1))->assertForbidden();
        $link = $this->link($user);
        $this->get($link.'tampered')->assertForbidden();
        $other = $this->pending();
        $this->actingAs($other)->get($link)->assertForbidden();
        $user->forceFill(['email' => 'changed-email@example.test'])->save();
        $this->actingAs($user->fresh())->get($link)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_pending_user_cannot_use_bearer_api_and_inactive_user_cannot_verify(): void
    {
        $user = $this->pending();
        $token = $user->createToken('pending-test', ['profile:read'])->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
        $user->forceFill(['is_active' => false])->save();
        $this->actingAs($user, 'web')->get($this->link($user))->assertRedirect('/login');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_is_authenticated_rate_limited_and_uses_saved_mailer(): void
    {
        Mail::fake();
        $this->post('/email/verification-notification')->assertRedirect('/login');
        $user = $this->pending();
        $this->actingAs($user)->post('/email/verification-notification')->assertRedirect('/email/verify');
        Mail::assertSent(AccountActivationMail::class, 1);
        $this->post('/email/verification-notification')->assertStatus(429);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_changing_email_requires_verification_when_enabled_and_smtp_failure_keeps_account_recoverable(): void
    {
        Mail::fake();
        MailSetting::create(['id' => 1, 'payload' => [...app(EmailSettings::class)->configuration(), 'activation_enabled' => true]]);
        $user = User::factory()->create();
        $version = app(UserData::class)->version($user);
        $updated = app(MutateUser::class)->execute($user, 'profile', ['email' => 'updated-activation@example.test', 'version' => $version], $user->id);
        $this->assertTrue($updated->needsEmailVerification());
        Mail::assertSent(AccountActivationMail::class, 1);
        $this->mock(ConfiguredMail::class)->shouldReceive('send')->once()->andThrow(new TransportException('Private SMTP diagnostic must not reach the browser'));
        $this->actingAs($updated)->from('/email/verify')->post('/email/verification-notification')->assertSessionHasErrors('email')->assertDontSee('Private SMTP diagnostic');
        $this->assertNull($updated->fresh()->email_verified_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'identity.verification_delivery_failed', 'actor_id' => $updated->id]);
    }
}
