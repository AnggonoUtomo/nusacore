<?php

namespace Tests\Feature;

use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use Illuminate\Support\Facades\DB;
use Tests\Support\SystemApiTestCase;

class SettingsReadApiTest extends SystemApiTestCase
{
    public function test_settings_return_only_code_allowlisted_values_and_preserve_types(): void
    {
        $actor = $this->actor(['system.settings.view']);
        $token = $this->token($actor, ['settings:read']);
        GlobalSetting::create(['key' => 'secret.example', 'group' => 'security', 'type' => 'string', 'value' => 'nilai-privat-jangan-tampil', 'is_public' => true, 'is_editable' => true]);
        GlobalSetting::create(['key' => 'security.impersonation.max_minutes', 'group' => 'security', 'type' => 'integer', 'value' => 15, 'is_public' => true, 'is_editable' => true]);
        GlobalSetting::create(['key' => 'ui.theme', 'group' => 'appearance', 'type' => 'enum', 'value' => 'dark', 'is_public' => false, 'is_editable' => true]);
        $response = $this->api('/settings', $token)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(7, 'data')->assertDontSee('nilai-privat-jangan-tampil')->assertDontSee('security.impersonation');
        $this->assertSame('dark', $response->json('data')['ui.theme']);
        $this->assertIsInt($response->json('data')['ui.table.search_min_chars']);
        $this->assertIsArray($response->json('data')['ui.table.page_size_options']);
        $this->assertIsBool($response->json('data')['ui.table.show_total_records']);
        $this->assertSame(0, DB::table('audit_logs')->count());
        $this->api('/settings?include=private', $token)->assertUnprocessable();
        $this->api('/settings', $token, 'PATCH', ['values' => []])->assertStatus(405);
    }

    public function test_settings_require_bearer_scope_and_live_permission(): void
    {
        $actor = $this->actor(['system.settings.view']);
        $token = $this->token($actor, ['settings:read']);
        $this->api('/settings')->assertUnauthorized();
        $this->api('/settings', $this->token($actor, ['profile:read']))->assertForbidden();
        $this->api('/settings', $token)->assertOk();
        $actor->revokePermissionTo('system.settings.view');
        $this->api('/settings', $token)->assertForbidden();
    }

    public function test_settings_module_disabled_is_denied(): void
    {
        $actor = $this->actor(['system.settings.view']);
        $token = $this->token($actor, ['settings:read']);
        $this->disableModule('system.global-settings');
        $this->api('/settings',$token)->assertForbidden();
    }
}
