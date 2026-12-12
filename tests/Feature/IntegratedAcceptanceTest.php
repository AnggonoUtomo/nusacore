<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\SystemApiTestCase;

class IntegratedAcceptanceTest extends SystemApiTestCase
{
    protected function prepareCookiesForRequest(): array
    {
        // Klien pengujian perlu mengikuti pergantian cookie sesi Web secara eksplisit.
        $this->withCookie(config('session.cookie'), app('session')->getId());

        return parent::prepareCookiesForRequest();
    }

    private function operator(): User
    {
        return $this->actor(array_keys(app(PermissionRegistry::class)->definitions()));
    }

    public function test_web_role_changes_and_revocation_apply_to_existing_bearer_and_web_preview(): void
    {
        $operator = $this->operator();
        $reader = User::factory()->create();
        $token = $this->token($reader, ['roles:read', 'permissions:read']);
        $permissionIds = Permission::whereIn('name', ['system.roles.view', 'system.permissions.view'])->pluck('id')->all();
        $this->api('/roles', $token)->assertForbidden();
        $this->actingAs($operator, 'web')->post('/system/access/roles', [
            'name' => 'Pembaca penerimaan terpadu', 'permission_ids' => $permissionIds,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $role = Role::where('name', 'Pembaca penerimaan terpadu')->firstOrFail();
        $this->patch('/system/users/'.$reader->id.'/roles', [
            'mode' => 'add', 'role_ids' => [$role->id],
            'version' => app(AccessData::class)->assignmentVersion($reader->fresh()),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->api('/roles/'.$role->id, $token)->assertOk()->assertJsonCount(2, 'data.permissions');
        $this->api('/permissions/effective', $token)->assertOk()->assertJsonPath('data.user.id', $reader->id)->assertJsonCount(2, 'data.permissions');

        $this->actingAs($operator->fresh(), 'web')->patch('/system/access/roles/'.$role->id, [
            'name' => $role->name,
            'permission_ids' => [Permission::where('name', 'system.permissions.view')->value('id')],
            'version' => app(AccessData::class)->version($role->fresh()),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->api('/roles', $token)->assertForbidden();
        $this->api('/permissions/effective', $token)->assertOk()->assertJsonCount(1, 'data.permissions')->assertJsonPath('data.permissions.0.name', 'system.permissions.view');
        $this->actingAs($reader->fresh(), 'web')->get('/system/access/roles')->assertForbidden();
        $this->get('/account/access')->assertOk()->assertInertia(fn ($page) => $page->where('preview.user.id', $reader->id)->has('preview.permissions', 1));
        $this->assertDatabaseHas('audit_logs', ['event' => 'roles.updated', 'source' => 'web', 'actor_id' => $operator->id]);
    }

    public function test_web_settings_updates_reach_api_without_publishing_private_settings(): void
    {
        $operator = $this->operator();
        $token = $this->token($operator, ['settings:read']);
        $this->actingAs($operator, 'web')->put('/system/settings', [
            'group' => 'appearance', 'version' => app(SettingsValues::class)->version(), 'values' => ['ui.accent' => 'forest'],
        ])->assertRedirect('/system/settings')->assertSessionHasNoErrors();
        $read = $this->api('/settings', $token)->assertOk()->assertJsonCount(7, 'data');
        $this->assertSame('forest', $read->json('data')['ui.accent']);
        $this->actingAs($operator->fresh(), 'web')->put('/system/settings', [
            'group' => 'security', 'version' => app(SettingsValues::class)->version(), 'values' => ['security.impersonation.max_minutes' => 10],
        ])->assertRedirect('/system/settings')->assertSessionHasNoErrors();
        $this->get('/system/settings')->assertOk()->assertInertia(fn ($page) => $page
            ->where('settings.values', fn ($values) => $values['security.impersonation.max_minutes'] === 10 && $values['ui.accent'] === 'forest'));
        $auditCount = DB::table('audit_logs')->count();
        $this->api('/settings', $token)->assertOk()->assertJsonCount(7, 'data')->assertDontSee('security.impersonation.max_minutes');
        $this->assertSame($auditCount, DB::table('audit_logs')->count());
    }

    public function test_api_and_web_mutations_share_safe_two_actor_audit_on_both_read_interfaces(): void
    {
        $operator = $this->operator();
        $token = $this->token($operator, ['users:create', 'audit-logs:read']);
        $created = $this->api('/users', $token, 'POST', [
            'name' => 'Akun penerimaan terpadu', 'email' => 'penerimaan.terpadu@example.test',
            'password' => 'Aman!Penerimaan2026', 'is_active' => true,
        ])->assertCreated();
        $id = $created->json('data.id');
        $this->actingAs($operator->fresh(), 'web')->patch('/system/users/'.$id, [
            'name' => 'Akun diperbarui lewat Web', 'version' => $created->json('data.version'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $rows = DB::table('audit_logs')->where('subject_id', $id)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertEqualsCanonicalizing(['api', 'web'], $rows->pluck('source')->all());
        foreach ($rows as $row) {
            $this->assertSame($operator->id, $row->actor_id);
            $this->assertSame($operator->id, $row->effective_actor_id);
            $this->assertNull($row->impersonation_session_id);
            $detail = $this->api('/audit-logs/'.$row->id, $token)->assertOk()
                ->assertJsonPath('data.actors_differ', false)->assertDontSee('Aman!Penerimaan2026')
                ->assertDontSee('penerimaan.terpadu@example.test')->json('data');
            $this->actingAs($operator->fresh(), 'web')->get('/system/audit-logs?detail='.$row->id)
                ->assertOk()->assertInertia(fn ($page) => $page->where('detail', $detail));
        }
        $this->assertSame(2, DB::table('audit_logs')->where('subject_id', $id)->count());
    }

    public function test_bearer_identity_is_independent_of_active_web_impersonation(): void
    {
        $operator = $this->operator();
        $target = $this->actor(['system.roles.view']);
        $integration = $this->actor(['system.roles.view', 'system.permissions.view']);
        $token = $this->token($integration, ['profile:read', 'roles:read', 'permissions:read']);
        $this->actingAs($operator, 'web')->post('/system/impersonation', [
            'target_user_id' => $target->id, 'reason' => 'Memeriksa pemisahan identitas Web dan API', 'mode' => 'read_only',
        ])->assertRedirect('/dashboard')->assertSessionHasNoErrors();
        $session = ImpersonationSession::findOrFail(session(StartImpersonation::MARKER));
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('auth.user.id', $target->id)->where('impersonation.id', $session->id));
        $this->api('/me', $token)->assertOk()->assertJsonPath('data.id', $integration->id);
        $this->api('/permissions/effective', $token)->assertOk()->assertJsonPath('data.user.id', $integration->id);
        $this->api('/roles', $token)->assertOk();
        $this->api('/roles')->assertUnauthorized();
        $this->assertNull($session->fresh()->ended_at);
        $this->actingAs($operator->fresh(), 'web')->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page->where('auth.user.id', $target->id)->where('impersonation.id', $session->id));
        $this->post('/system/impersonation/stop')->assertRedirect('/dashboard');
        $this->assertNotNull($session->fresh()->ended_at);
    }

    public function test_rate_limit_is_shared_across_old_new_operations_and_tokens_but_isolates_users(): void
    {
        $this->travelTo(now()->startOfMinute()->addSeconds(5));
        try {
            $actor = $this->actor(['system.roles.view', 'system.permissions.view']);
            $old = $this->token($actor, ['profile:read']);
            $new = $this->token($actor, ['roles:read', 'permissions:read']);
            for ($request = 0; $request < 60; $request++) {
                $this->api($request % 2 === 0 ? '/me' : '/roles', $request % 2 === 0 ? $old : $new)->assertOk();
            }
            $this->api('/permissions', $new)->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('code', 'too_many_requests');
            $other = $this->actor(['system.roles.view']);
            $this->api('/roles', $this->token($other, ['roles:read']))->assertOk();
        } finally {
            $this->travelBack();
        }
    }
}
