<?php

namespace Tests\Feature;

use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use Illuminate\Support\Facades\DB;
use Tests\Support\SystemApiTestCase;

class LoginLogsReadApiTest extends SystemApiTestCase
{
    private function row($actor, string $outcome = 'success', int $days = 0): LoginLog
    {
        return LoginLog::create(['user_id' => $actor->id, 'identifier_masked' => 'u***@***', 'outcome' => $outcome, 'source' => 'web', 'ip_address' => '198.51.100.33', 'user_agent' => 'Chrome/130 RAHASIA-UA', 'occurred_at' => now()->subDays($days)->subMinute(), 'context' => ['critical' => true, 'secret' => 'RAHASIA-CONTEXT']]);
    }

    public function test_lists_and_details_share_privacy_permissions_and_time_bounds(): void
    {
        $actor = $this->actor(['system.login_logs.view']);
        $token = $this->token($actor, ['login-logs:read']);
        $row = $this->row($actor);
        $failed = $this->row($actor, 'failure');
        $old = $this->row($actor, 'success', 40);
        $response = $this->api('/login-logs', $token)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 10)->assertDontSee('RAHASIA')->assertDontSee('198.51.100')->assertDontSee('user_agent');
        $this->assertStringNotContainsString('saved_table_views', json_encode($response->json()));
        $this->api('/login-logs/'.$failed->id, $token)->assertOk()->assertJsonPath('data.user_id', null)->assertDontSee($actor->name);
        $this->api('/login-logs?filters[outcome]=success&filters[period]=90', $token)->assertOk()->assertJsonCount(2, 'data');
        $this->api('/login-logs?page=999', $token)->assertOk()->assertJsonCount(0, 'data');
        $actor->givePermissionTo('system.login_logs.view_sensitive');
        $this->api('/login-logs/'.$row->id, $token)->assertOk()->assertJsonPath('data.ip_address', '198.51.100.0')->assertJsonPath('data.user_agent', 'Chrome')->assertDontSee('RAHASIA');
        $actor->revokePermissionTo('system.login_logs.view_sensitive');
        $this->api('/login-logs/'.$row->id, $token)->assertOk()->assertJsonMissingPath('data.ip_address');
        $this->assertSame(3, LoginLog::count());
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    public function test_validation_details_and_unsupported_methods_are_bounded(): void
    {
        $actor = $this->actor(['system.login_logs.view']);
        $token = $this->token($actor, ['login-logs:read']);
        $row = $this->row($actor);
        foreach (['per_page=1', 'search=ab', 'sort=password', 'direction=bad', 'filters[period]=999', 'filters[user]=bad', 'filters[secret]=x', 'view=x'] as $q) {
            $this->api('/login-logs?'.$q, $token)->assertUnprocessable();
        }
        $this->api('/login-logs/'.$row->id.'?raw=1', $token)->assertUnprocessable();
        $this->api('/login-logs/bad', $token)->assertNotFound();
        $this->api('/login-logs/01ARZ3NDEKTSV4RRFFQ69G5FAV', $token)->assertNotFound();
        $this->api('/login-logs/'.$row->id, $token, 'DELETE')->assertStatus(405);
        $this->api('/login-logs/export', $token)->assertNotFound();
    }

    public function test_bearer_permissions_and_module_state_are_enforced(): void
    {
        $actor = $this->actor(['system.login_logs.view']);
        $token = $this->token($actor, ['login-logs:read']);
        $this->api('/login-logs')->assertUnauthorized();
        $this->api('/login-logs', $this->token($actor, ['profile:read']))->assertForbidden();
        $actor->revokePermissionTo('system.login_logs.view');
        $this->api('/login-logs', $token)->assertForbidden();
        $actor->givePermissionTo('system.login_logs.view');
        $this->disableModule('system.login-log');
        $this->api('/login-logs',$token)->assertForbidden();
    }
}
