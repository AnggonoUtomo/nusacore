<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\Impersonation\Application\Actions\EndImpersonation;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Database\Seeders\ImpersonationDemoSeeder;
use App\Modules\System\Impersonation\Database\Seeders\ImpersonationPermissionSeeder;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use DatabaseTransactions;

    protected function prepareCookiesForRequest(): array
    {
        // Klien HTTP Laravel tidak menyimpan kuki respons otomatis seperti browser.
        $this->withCookie(config('session.cookie'), app('session')->getId());

        return parent::prepareCookiesForRequest();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ImpersonationPermissionSeeder::class);
    }

    private function actor(): User
    {
        $u = User::factory()->create();
        $u->givePermissionTo('system.impersonation.start');

        return $u;
    }

    private function start(User $operator, User $target, string $mode = 'read_only'): ImpersonationSession
    {
        $this->actingAs($operator)->post('/system/impersonation', ['target_user_id' => $target->id, 'reason' => 'Meninjau kendala akses pengguna', 'mode' => $mode])->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        return ImpersonationSession::findOrFail(session(StartImpersonation::MARKER));
    }

    public function test_workspace_denies_users_without_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/system/impersonation')->assertForbidden();
    }

    public function test_start_uses_effective_identity_rotates_session_and_keeps_original_authentication(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $this->actingAs($o);
        $old = app('session')->getId();
        $this->withSession([Auth::guard('web')->getName() => $o->id]);
        $s = $this->start($o, $t);
        $this->assertTrue($s->expires_at->isFuture());
        $this->assertNotSame($old, app('session')->getId());
        $this->assertSame($o->id, session(Auth::guard('web')->getName()));
        $this->assertSame(900, $s->expires_at->timestamp - $s->started_at->timestamp);
        $this->assertNotSame('Meninjau kendala akses pengguna', DB::table('impersonation_sessions')->where('id', $s->id)->value('reason'));
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $t->id)->where('impersonation.id', $s->id)->where('impersonation.target_name', $t->name)->where('auth.canManageTokens', false));
        $this->assertSame($o->id, Auth::id());
        $this->assertNull(app(ImpersonationContext::class)->session);
        $this->assertSame(0, DB::table('login_logs')->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.started', 'actor_id' => $o->id, 'effective_actor_id' => $t->id, 'impersonation_session_id' => $s->id]);
    }

    public function test_target_rules_meaningful_reason_and_nested_start_are_enforced(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $higher = User::factory()->create();
        $higher->givePermissionTo(Permission::findOrCreate('system.users.update', 'web'));
        $inactive = User::factory()->create(['is_active' => false]);
        $deleted = User::factory()->create();
        $deleted->delete();
        $super = User::factory()->create();
        $super->assignRole('super-admin');
        $this->actingAs($o);
        foreach ([$o, $higher, $inactive, $deleted, $super] as $bad) {
            $this->post('/system/impersonation', ['target_user_id' => $bad->id, 'reason' => 'Meninjau target tidak sah', 'mode' => 'read_only'])->assertForbidden();
        }
        foreach (['   abc   ', '123456789012', ''] as $bad) {
            $this->postJson('/system/impersonation', ['target_user_id' => $t->id, 'reason' => $bad, 'mode' => 'read_only'])->assertUnprocessable();
        }
        $this->assertSame(0, ImpersonationSession::count());
        $this->assertSame(5, DB::table('audit_logs')->where('event', 'impersonation.denied')->count());
        $s = $this->start($o, $t);
        $this->post('/system/impersonation', ['target_user_id' => $higher->id, 'reason' => 'Mencoba sesi bertingkat', 'mode' => 'read_only'])->assertForbidden();
        $this->assertSame(1, ImpersonationSession::count());
    }

    public function test_manual_stop_is_idempotent_and_cannot_take_a_client_session_id(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $old = session()->getId();
        $this->post('/system/impersonation/stop', ['session_id' => (string) Str::ulid()])->assertRedirect('/dashboard');
        $this->assertNotSame($old, session()->getId());
        $this->assertFalse(session()->has(StartImpersonation::MARKER));
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $o->id)->where('impersonation', null));
        $this->post('/system/impersonation/stop')->assertRedirect('/dashboard');
        $this->assertSame('manual', $s->fresh()->ended_reason);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'impersonation.stopped')->count());
    }

    public function test_expiration_rejects_mutation_and_ends_at_the_deadline(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $this->travel(16)->minutes();
        $this->patch('/account/preferences', ['theme' => 'dark'])->assertForbidden();
        $this->assertSame('expired', $s->fresh()->ended_reason);
        $this->assertTrue($s->fresh()->ended_at->equalTo($s->expires_at));
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $o->id)->where('impersonation', null));
        $this->travelBack();
    }

    public function test_permission_revocation_and_target_privilege_changes_stop_before_handler(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $t->givePermissionTo(Permission::findOrCreate('system.users.update', 'web'));
        $this->get('/dashboard')->assertRedirect('/dashboard');
        $this->assertSame('access_revoked', $s->fresh()->ended_reason);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $o->id));
        $t->revokePermissionTo('system.users.update');
        $s2 = $this->start($o, $t);
        $o->revokePermissionTo('system.impersonation.start');
        $this->post('/account/notifications/read-all')->assertForbidden();
        $this->assertSame('access_revoked', $s2->fresh()->ended_reason);
    }

    public function test_binding_and_disabled_module_fail_closed(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        session()->setId(Str::random(40));
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertFalse(session()->has(StartImpersonation::MARKER));
        $this->assertGuest();
        $this->actingAs($o);
        $s2 = $this->start($o, $t);
        $m = app(ModuleAvailability::class)->manifests();
        $m['system.impersonation']['enabled'] = false;
        $this->partialMock(ModuleAvailability::class)->shouldReceive('manifests')->andReturn($m);
        $this->get('/dashboard')->assertRedirect('/dashboard');
        $this->assertNotNull($s2->fresh()->ended_at);
    }

    public function test_sensitive_routes_and_all_unlisted_writes_are_denied(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        foreach (['/account/tokens', '/system/users/create', '/system/users/'.$t->id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach ([['post', '/account/tokens'], ['patch', '/account/profile'], ['post', '/system/users'], ['post', '/system/access/roles'], ['put', '/system/settings'], ['delete', '/system/users/'.$t->id], ['patch', '/account/preferences'], ['post', '/account/tables/system.users/exports'], ['post', '/account/tables/system.users/views'], ['post', '/account/notifications/bulk-read']] as [$verb,$url]) {
            $this->$verb($url, [])->assertForbidden();
        }
        $this->get('/api/v1/impersonation')->assertNotFound();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertNull($s->fresh()->ended_at);
    }

    public function test_controlled_write_requires_both_permissions_and_audits_both_actors(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $perm = Permission::findOrCreate('system.notifications.bulk_read', 'web');
        $o->givePermissionTo($perm);
        $t->givePermissionTo($perm);
        $id = (string) Str::ulid();
        $t->notifications()->create(['id' => $id, 'type' => 'test', 'data' => ['title' => 'Pesan uji']]);
        $s = $this->start($o, $t, 'controlled_write');
        $this->post('/account/notifications/bulk-read', ['ids' => [$id]])->assertSessionHasNoErrors();
        $this->assertNotNull($t->notifications()->find($id)->read_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'notifications.marked_read', 'actor_id' => $o->id, 'effective_actor_id' => $t->id, 'impersonation_session_id' => $s->id]);
        $o->revokePermissionTo($perm);
        $this->post('/account/notifications/bulk-read', ['ids' => [$id]])->assertForbidden();
        $this->assertNotNull($s->fresh()->ended_at);
    }

    public function test_logout_closes_impersonation_and_scheduler_is_idempotent(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame('logout', $s->fresh()->ended_reason);
        $this->assertFalse(session()->has(StartImpersonation::MARKER));
        $s2 = $this->start($o, $t);
        $this->travel(16)->minutes();
        $this->artisan('nusacore:impersonation-expire')->assertSuccessful();
        $this->artisan('nusacore:impersonation-expire')->assertSuccessful();
        $this->assertSame('expired', $s2->fresh()->ended_reason);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'impersonation.expired')->count());
        $this->travelBack();
    }

    public function test_history_is_private_seeding_idempotent_and_transitions_rollback_on_audit_failure(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $this->post('/system/impersonation/stop');
        $other = $this->actor();
        $this->actingAs($other)->get('/system/impersonation')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 0));
        $this->actingAs($o)->get('/system/impersonation')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1)->where('table.data.0.reason', 'Meninjau kendala akses pengguna')->missing('table.data.0.client_context'));
        $this->seed(ImpersonationDemoSeeder::class);
        $this->seed(ImpersonationDemoSeeder::class);
        $this->assertSame(1, ImpersonationSession::count());
        DB::listen(function ($q) {
            if (str_starts_with($q->sql, 'insert into "audit_logs"')) {
                throw new \RuntimeException('Simulasi audit gagal');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($o)->post('/system/impersonation', ['target_user_id' => $t->id, 'reason' => 'Menguji pembatalan transaksi', 'mode' => 'read_only']);
            $this->fail('Harus membatalkan sesi');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi audit gagal', $e->getMessage());
        }$this->assertSame(1, ImpersonationSession::count());
        $this->assertFalse(session()->has(StartImpersonation::MARKER));
    }

    public function test_timezone_duration_setting_and_stop_audit_failure_are_safe(): void
    {
        DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
        GlobalSetting::create(['key' => 'security.impersonation.max_minutes', 'group' => 'security', 'type' => 'integer', 'value' => 2, 'is_public' => false, 'is_editable' => true]);
        app(SettingsValues::class)->forget();
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $this->assertTrue($s->expires_at->isFuture());
        $this->assertSame(120, $s->expires_at->timestamp - $s->started_at->timestamp);
        DB::listen(function ($q) {
            if (str_starts_with($q->sql, 'insert into "audit_logs"')) {
                throw new \RuntimeException('Simulasi audit akhir gagal');
            }
        });
        try {
            app(EndImpersonation::class)->execute($s->id);
            $this->fail('Akhir sesi harus dibatalkan');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi audit akhir gagal', $e->getMessage());
        }
        $this->assertNull($s->fresh()->ended_at);
    }

    public function test_controlled_write_rolls_back_if_two_actor_audit_fails(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $perm = Permission::findOrCreate('system.notifications.bulk_read', 'web');
        $o->givePermissionTo($perm);
        $t->givePermissionTo($perm);
        $id = (string) Str::ulid();
        $t->notifications()->create(['id' => $id, 'type' => 'test', 'data' => ['title' => 'Pesan uji']]);
        $this->start($o, $t, 'controlled_write');
        DB::listen(function ($q) {
            if (str_starts_with($q->sql, 'insert into "audit_logs"')) {
                throw new \RuntimeException('Simulasi audit tulis gagal');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->post('/account/notifications/bulk-read', ['ids' => [$id]]);
            $this->fail('Penulisan harus dibatalkan');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi audit tulis gagal', $e->getMessage());
        }
        $this->assertNull($t->notifications()->find($id)->read_at);
        $this->assertNull(app(ImpersonationContext::class)->session);
    }

    public function test_deactivated_operator_and_deleted_target_cannot_continue(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $s = $this->start($o, $t);
        $o->forceFill(['is_active' => false])->save();
        $this->get('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertNotNull($s->fresh()->ended_at);
        $this->assertGuest();
        $o->forceFill(['is_active' => true])->save();
        $s2 = $this->start($o, $t);
        $t->delete();
        $this->get('/dashboard')->assertRedirect('/dashboard');
        $this->assertSame('access_revoked', $s2->fresh()->ended_reason);
    }

    public function test_token_metadata_is_not_shared_even_when_target_has_token_permission(): void
    {
        $o = $this->actor();
        $t = User::factory()->create();
        $o->givePermissionTo('system.tokens.view');
        $t->givePermissionTo('system.tokens.view');
        $this->start($o, $t);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.canManageTokens', false)->where('summary.active_tokens', null)->where('auth.permissions', []));
        $this->get('/account/tokens')->assertForbidden();
    }
}
