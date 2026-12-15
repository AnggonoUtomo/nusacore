<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Application\EmailSettings;
use App\Modules\System\GlobalSettings\Database\Seeders\GlobalSettingsPermissionSeeder;
use App\Modules\System\GlobalSettings\Mail\ConnectionTestMail;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GlobalSettingsPermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => AccessRules::SYSTEM, 'guard_name' => 'web']));

        return $user;
    }

    private function payload(array $changes = []): array
    {
        return [...app(EmailSettings::class)->workspace()['config'], 'version' => app(EmailSettings::class)->workspace()['version'],
            'smtp_password' => '', 'clear_password' => false, ...$changes];
    }

    public function test_email_credentials_are_restricted_to_administrators(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/system/settings')->assertForbidden();
        $this->put('/system/settings/email', [])->assertForbidden();
        $this->post('/system/settings/email/test', [])->assertForbidden();
    }

    public function test_smtp_secret_is_encrypted_hidden_from_props_and_audit_and_retained_when_blank(): void
    {
        $this->actingAs($this->admin());
        $secret = ' smtp-test-secret-only ';
        $this->put('/system/settings/email', $this->payload(['mode' => 'smtp', 'host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'mailer@example.test', 'smtp_password' => $secret]))->assertRedirect('/system/settings?section=email');
        $stored = DB::table('mail_settings')->where('id', 1)->value('payload');
        $this->assertStringNotContainsString($secret, $stored);
        $this->assertStringNotContainsString($secret, json_encode(app(EmailSettings::class)->workspace()));
        $this->assertStringNotContainsString($secret, json_encode(DB::table('audit_logs')->where('event', 'settings.email_updated')->first()));
        $this->get('/system/settings?section=email')->assertOk()->assertDontSee($secret);
        $this->put('/system/settings/email', $this->payload(['from_name' => 'Updated sender']))->assertRedirect();
        $this->assertSame($secret, app(EmailSettings::class)->configuration()['password']);
        $this->put('/system/settings/email', $this->payload(['clear_password' => true]))->assertRedirect();
        $this->assertSame('', app(EmailSettings::class)->configuration()['password']);
    }

    public function test_invalid_host_and_port_stale_version_and_unsafe_remote_smtp_are_rejected(): void
    {
        $this->actingAs($this->admin());
        $this->put('/system/settings/email', $this->payload(['host' => 'https://smtp.example.test/path', 'port' => 70000]))->assertSessionHasErrors(['host', 'port']);
        $this->put('/system/settings/email', $this->payload(['version' => str_repeat('0', 64)]))->assertSessionHasErrors('version');
        $this->put('/system/settings/email', $this->payload(['mode' => 'smtp', 'host' => 'smtp.example.test', 'encryption' => 'none']))->assertSessionHasErrors('encryption');
    }

    public function test_mailhog_profile_uses_saved_sender_and_test_can_only_target_the_logged_in_admin(): void
    {
        Mail::fake();
        $actor = $this->admin();
        $this->actingAs($actor)->put('/system/settings/email', $this->payload(['mode' => 'mailhog', 'host' => '127.0.0.1', 'port' => 1025, 'encryption' => 'none', 'activation_enabled' => true]))->assertRedirect();
        $this->post('/system/settings/email/test', ['version' => app(EmailSettings::class)->workspace()['version'], 'recipient' => 'outsider@example.test'])->assertSessionHasErrors('recipient');
        $this->post('/system/settings/email/test', ['version' => app(EmailSettings::class)->workspace()['version']])->assertRedirect();
        Mail::assertSent(ConnectionTestMail::class, fn ($mail) => $mail->hasTo($actor->email));
    }

    public function test_application_admin_can_configure_email_but_delegated_settings_editor_cannot(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin)->get('/system/settings')->assertOk()->assertInertia(fn ($page) => $page->has('email.config')->where('email.password_set', false));
        $this->put('/system/settings/email', $this->payload())->assertRedirect();
        $editor = User::factory()->create();
        $editor->givePermissionTo(['system.settings.view', 'system.settings.update']);
        $this->actingAs($editor)->get('/system/settings')->assertOk()->assertInertia(fn ($page) => $page->where('email', null));
        $this->put('/system/settings/email', $this->payload())->assertForbidden();
    }

    public function test_failed_validation_never_flashes_smtp_secret_to_session(): void
    {
        $this->actingAs($this->admin())->from('/system/settings?section=email')->put('/system/settings/email', $this->payload(['smtp_password' => 'Private-Smtp-Test-Secret', 'port' => 0]))->assertSessionHasErrors('port');
        $this->assertNull(session()->getOldInput('smtp_password'));
    }
}
