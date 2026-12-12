<?php

namespace Tests\Feature;

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use Tests\Support\SystemApiTestCase;

class ModuleHealthReadApiTest extends SystemApiTestCase
{
    public function test_module_metadata_is_filtered_before_count_and_pagination(): void
    {
        $actor = $this->actor(['system.modules.view']);
        $token = $this->token($actor, ['modules:read']);
        $response = $this->api('/modules', $token)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertContains('system.module-registry', array_column($response->json('data'), 'key'));
        $this->assertNotContains('system.user-management', array_column($response->json('data'), 'key'));
        foreach ($response->json('data') as $item) {
            $this->assertEqualsCanonicalizing(['key', 'name', 'version'], array_keys($item));
        }
        $this->api('/modules?search=system.user-management', $token)->assertOk()->assertJsonPath('meta.total', 0);
        $actor->givePermissionTo('system.users.view');
        $this->api('/modules?search=system.user-management', $token)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonCount(1, 'data');
        $this->api('/modules?page=999', $token)->assertOk()->assertJsonCount(0, 'data');
        foreach (['namespace=App', 'sort=providers', 'search=ab', 'filters[status]=all', 'per_page=1000'] as $q) {
            $this->api('/modules?'.$q, $token)->assertUnprocessable();
        }
        $this->api('/modules', $token, 'PATCH')->assertStatus(405);
    }

    public function test_health_exposes_only_statuses_without_details_or_refresh_controls(): void
    {
        $actor = $this->actor(['system.health.view']);
        $token = $this->token($actor, ['health:read']);
        $this->mock(SystemDiagnostics::class)->shouldReceive('snapshot')->andReturn(['checked_at' => '2026-12-13T00:00:00Z', 'checks' => [
            ['key' => 'database', 'status' => 'critical', 'message' => 'RAHASIA-DATABASE', 'advice' => 'RAHASIA-PATH', 'values' => ['password' => 'RAHASIA-PASSWORD']],
            ['key' => 'runtime', 'status' => 'healthy', 'message' => 'Versi internal']], 'summary' => ['healthy' => 1, 'warning' => 0, 'critical' => 1]]);
        $response = $this->api('/health', $token)->assertOk()->assertJsonPath('data.status', 'critical')->assertJsonPath('data.summary.critical', 1)->assertJsonCount(2, 'data.checks')->assertDontSee('RAHASIA')->assertDontSee('message')->assertDontSee('values');
        $this->assertEqualsCanonicalizing(['status', 'checked_at', 'summary', 'checks'], array_keys($response->json('data')));
        $this->api('/health?refresh=1', $token)->assertUnprocessable();
        $this->api('/health', $token, 'POST')->assertStatus(405);
    }

    public function test_metadata_and_health_require_separate_scopes_and_live_permissions(): void
    {
        $actor = $this->actor(['system.modules.view', 'system.health.view']);
        $token = $this->token($actor, ['modules:read', 'health:read']);
        foreach (['/modules', '/health'] as $path) {
            $this->api($path)->assertUnauthorized();
            $this->api($path, $this->token($actor, ['profile:read']))->assertForbidden();
        }
        $actor->revokePermissionTo(['system.modules.view', 'system.health.view']);
        $this->api('/modules', $token)->assertForbidden();
        $this->api('/health', $token)->assertForbidden();
    }

    public function test_module_registry_inactive_blocks_its_api(): void
    {
        $actor = $this->actor(['system.modules.view']);
        $token = $this->token($actor, ['modules:read']);
        $this->disableModule('system.module-registry');
        $this->api('/modules', $token)->assertForbidden();
    }

    public function test_health_inactive_blocks_its_api(): void
    {
        $actor = $this->actor(['system.health.view']);
        $token = $this->token($actor,['health:read']);
        $this->disableModule('system.system-health');
        $this->api('/health',$token)->assertForbidden();
    }
}
