<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\SystemApiTestCase;

class AuditLogsReadApiTest extends SystemApiTestCase
{
    private function row($actor, int $days = 0, bool $unknown = false): string
    {
        $id = (string) Str::ulid();
        DB::table('audit_logs')->insert(['id' => $id, 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'api',
            'module' => $unknown ? 'RAHASIA-MODULE' : 'UserManagement', 'event' => $unknown ? 'RAHASIA-EVENT' : 'users.updated', 'subject_type' => 'user', 'subject_id' => $actor->id,
            'old_values' => json_encode(['email' => 'RAHASIA-EMAIL', 'password' => 'RAHASIA-PASSWORD']), 'new_values' => json_encode(['email' => 'BARU-PRIVAT', 'password' => 'BARU-PASSWORD']),
            'context' => json_encode(['critical' => true, 'token' => 'RAHASIA-TOKEN']), 'created_at' => now()->subDays($days)->subMinute()]);

        return $id;
    }

    public function test_audit_lists_and_details_use_filtered_shared_representation(): void
    {
        $actor = $this->actor(['system.audit.view']);
        $token = $this->token($actor, ['audit-logs:read']);
        $id = $this->row($actor);
        $unknown = $this->row($actor, 0, true);
        $this->row($actor, 40);
        $this->api('/audit-logs', $token)->assertOk()->assertJsonCount(2, 'data')->assertDontSee('RAHASIA')->assertDontSee('old_values')->assertDontSee('context');
        $this->api('/audit-logs/'.$id, $token)->assertOk()->assertJsonCount(1, 'data.changes')->assertDontSee('RAHASIA')->assertDontSee('BARU-PRIVAT')->assertJsonPath('data.source', 'API');
        $this->api('/audit-logs/'.$unknown, $token)->assertOk()->assertJsonPath('data.module', 'Modul lain')->assertJsonPath('data.event', 'Kejadian lain')->assertJsonCount(0, 'data.changes');
        $this->api('/audit-logs?filters[module]=UserManagement&filters[period]=90', $token)->assertOk()->assertJsonCount(2, 'data');
        $this->api('/audit-logs?page=999', $token)->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(3, DB::table('audit_logs')->count());
    }

    public function test_audit_input_and_routes_are_read_only_and_bounded(): void
    {
        $actor = $this->actor(['system.audit.view']);
        $token = $this->token($actor, ['audit-logs:read']);
        $id = $this->row($actor);
        foreach (['sort=subject_id', 'per_page=1000', 'search=ab', 'filters[module]=rahasia', 'filters[event]=bad', 'filters[actor]=bad', 'filters[other]=x', 'export=1'] as $q) {
            $this->api('/audit-logs?'.$q, $token)->assertUnprocessable();
        }
        $this->api('/audit-logs/'.$id.'?raw=1', $token)->assertUnprocessable();
        $this->api('/audit-logs/bad', $token)->assertNotFound();
        $this->api('/audit-logs/01ARZ3NDEKTSV4RRFFQ69G5FAV', $token)->assertNotFound();
        $this->api('/audit-logs/'.$id, $token, 'PATCH', ['event' => 'ubah'])->assertStatus(405);
        $this->api('/audit-logs/export', $token)->assertNotFound();
    }

    public function test_audit_api_requires_bearer_permission_and_active_module(): void
    {
        $actor = $this->actor(['system.audit.view']);
        $token = $this->token($actor, ['audit-logs:read']);
        $this->api('/audit-logs')->assertUnauthorized();
        $this->api('/audit-logs', $this->token($actor, ['profile:read']))->assertForbidden();
        $actor->revokePermissionTo('system.audit.view');
        $this->api('/audit-logs', $token)->assertForbidden();
        $actor->givePermissionTo('system.audit.view');
        $this->disableModule('system.audit-log');
        $this->api('/audit-logs',$token)->assertForbidden();
    }
}
