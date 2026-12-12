<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Core\Tables\BuildTableExport;
use App\Core\Tables\SavedTableView;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Actions\PruneAuditLogs;
use App\Modules\System\AuditLog\Database\Seeders\AuditLogDemoSeeder;
use App\Modules\System\AuditLog\Database\Seeders\AuditLogPermissionSeeder;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AuditLogPermissionSeeder::class);
        // Hanya basis data pengujian, dalam transaksi yang dipulihkan setiap kasus.
        $this->assertSame('nusacore_testing', DB::connection()->getDatabaseName());
        DB::table('audit_logs')->delete();
    }

    private function actor(bool $export = false): User
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo('system.audit.view');
        if ($export) {
            $actor->givePermissionTo('system.audit.export');
        }

        return $actor;
    }

    private function row(User $actor, array $values = []): string
    {
        $id = (string) Str::ulid();
        DB::table('audit_logs')->insert(array_replace(['id' => $id, 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => null, 'source' => 'web', 'module' => 'UserManagement', 'event' => 'users.updated',
            'subject_type' => 'user', 'subject_id' => $actor->id, 'old_values' => '{"password":"PRIVATE_OLD","is_active":false}',
            'new_values' => '{"token":"PRIVATE_NEW","is_active":true}', 'context' => '{"critical":true,"secret":"PRIVATE_CONTEXT"}',
            'created_at' => now()->subHour()->utc()->toIso8601String()], $values));

        return $id;
    }

    public function test_workspace_denies_unprivileged_readers(): void
    {
        $this->actingAs(User::factory()->create())->get('/system/audit-logs')->assertForbidden();
    }

    public function test_access_is_checked_on_detail_partial_requests_and_disabled_module(): void
    {
        $this->get('/system/audit-logs')->assertRedirect('/login');
        $actor = $this->actor();
        $id = $this->row($actor);
        $this->actingAs($actor)->get('/system/audit-logs')->assertOk()->assertInertia(fn (Assert $p) => $p->component('System/AuditLogs/Index')->has('table.data', 1)->where('detail', null)->where('table.can.export', false));
        $actor->revokePermissionTo('system.audit.view');
        $this->get('/system/audit-logs?detail='.$id, ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'System/AuditLogs/Index', 'X-Inertia-Partial-Data' => 'detail', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/'))])->assertForbidden();
        $actor->givePermissionTo('system.audit.view');
        $manifests = app(ModuleAvailability::class)->manifests();
        $manifests['system.audit-log']['enabled'] = false;
        $this->partialMock(ModuleAvailability::class)->shouldReceive('manifests')->andReturn($manifests);
        $this->get('/system/audit-logs?detail='.$id)->assertForbidden();
        $this->get('/system/audit-logs')->assertForbidden();
        // Identity bergantung pada AuditLog; menonaktifkannya menutup shell juga.
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_detail_keeps_two_actors_and_redacts_raw_unknown_values_and_metadata(): void
    {
        $actor = $this->actor();
        $effective = User::factory()->create(['name' => 'Operator Efektif']);
        $effective->delete();
        $session = (string) Str::ulid();
        $id = $this->row($actor, ['effective_actor_id' => $effective->id, 'impersonation_session_id' => $session]);
        $response = $this->actingAs($actor)->get('/system/audit-logs?detail='.$id)->assertInertia(fn (Assert $p) => $p
            ->where('detail.original_actor', $actor->name)->where('detail.effective_actor', 'Operator Efektif')->where('detail.actors_differ', true)
            ->where('detail.session_id', $session)->where('detail.critical', true)->where('detail.changes.0.before', 'Nonaktif')->where('detail.changes.0.after', 'Aktif')
            ->missing('detail.context')->missing('detail.old_values')->missing('detail.new_values')->missing('table.data.0.old_values'));
        foreach (['PRIVATE_OLD', 'PRIVATE_NEW', 'PRIVATE_CONTEXT'] as $secret) {
            $response->assertDontSee($secret);
        }
        $unknown = $this->row($actor, ['event' => 'PRIVATE_EVENT', 'module' => 'PRIVATE_MODULE', 'subject_type' => 'PRIVATE_SUBJECT', 'subject_id' => 'PRIVATE_ID']);
        $this->get('/system/audit-logs?detail='.$unknown)->assertInertia(fn (Assert $p) => $p->where('detail.event', 'Kejadian lain')->where('detail.subject_id', null)->has('detail.changes', 0))->assertDontSee('PRIVATE_');
        $this->get('/system/audit-logs?search=PRIVATE')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 0));
        $this->getJson('/system/audit-logs?detail=not-ulid')->assertUnprocessable();
        $this->get('/system/audit-logs?detail='.(string) Str::ulid())->assertNotFound();
        foreach (['post', 'patch', 'delete'] as $method) {
            $this->$method('/system/audit-logs')->assertStatus(405);
        }
        $record = AuditLog::findOrFail($id);
        try {
            $record->delete();
            $this->fail('Audit tidak boleh dihapus melalui model');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('tidak dapat dihapus', $e->getMessage());
        }
        $this->assertDatabaseHas('audit_logs', ['id' => $id]);
    }

    public function test_filters_literal_search_pagination_summary_and_bounded_period(): void
    {
        $actor = $this->actor();
        $actor->update(['name' => 'Operator 50%_']);
        for ($i = 0; $i < 12; $i++) {
            $this->row($actor, ['created_at' => now()->subMinutes($i + 1)->utc()->toIso8601String()]);
        }
        $this->row($actor, ['module' => 'ApplicationShell', 'event' => 'tables.exported', 'context' => '{"critical":false}']);
        $this->row($actor, ['created_at' => now()->subDays(31)->utc()->toIso8601String(), 'module' => 'AccessControl', 'event' => 'roles.updated']);
        $this->actingAs($actor)->get('/system/audit-logs?filters[module]=UserManagement&filters[actor]='.$actor->id.'&filters[event]=users.updated&filters[subject]=user&page=99')
            ->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 12)->where('table.meta.current_page', 2)->has('table.data', 2)->where('summary.activities', 13)->where('summary.changes', 12)->where('summary.sensitive', 12));
        $this->get('/system/audit-logs?filters[period]=90&filters[module]=AccessControl')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1));
        $this->get('/system/audit-logs?search=50%25_')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 13));
        $this->get('/system/audit-logs?search=Pengguna')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 13));
        $this->get('/system/audit-logs?search='.strtolower($actor->id))->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 13));
        foreach (['search=ab', 'sort=password', 'filters[period]=999', 'filters[event]=PRIVATE', 'per_page=999'] as $query) {
            $this->getJson('/system/audit-logs?'.$query)->assertUnprocessable();
        }
    }

    public function test_saved_views_are_private_and_reopen_detail_without_losing_filters(): void
    {
        $owner = $this->actor();
        $other = $this->actor();
        $id = $this->row($owner);
        $base = '/account/tables/system.audit_logs/views';
        $this->actingAs($owner)->post($base, ['name' => 'Perubahan pengguna', 'is_default' => true, 'definition' => ['filters' => ['module' => 'UserManagement'], 'columns' => ['created_at', 'original_actor', 'event']]])->assertSessionHasNoErrors();
        $view = SavedTableView::where('owner_user_id', $owner->id)->sole();
        $this->get('/system/audit-logs?view='.$view->id.'&detail='.$id)->assertInertia(fn (Assert $p) => $p->where('table.view_id', $view->id)->where('table.state.filters.module', 'UserManagement')->where('detail.id', $id));
        $this->actingAs($other)->get('/system/audit-logs?view='.$view->id)->assertNotFound();
        $this->patch($base.'/'.$view->id, ['name' => 'Curian', 'definition' => ['filters' => ['module' => 'UserManagement']]])->assertNotFound();
    }

    public function test_csv_uses_safe_columns_filters_and_separate_permission_on_download(): void
    {
        Storage::fake('local');
        $owner = $this->actor(true);
        $other = $this->actor(true);
        $owner->update(['name' => '=SUM(1,2)']);
        $this->row($owner);
        $this->row($owner, ['module' => 'Identity', 'event' => 'token.created']);
        $exports = app(TableExports::class);
        $id = $exports->start($owner, TableRegistry::AUDIT_LOGS, ['format' => 'csv', 'filters' => ['module' => 'UserManagement']]);
        $status = $exports->status($owner, $id);
        $this->assertSame('ready', $status['status']);
        $this->assertSame(1, $status['row_count']);
        $csv = Storage::disk('local')->get('table-exports/'.$owner->id.'/'.$id.'.csv');
        foreach (['Waktu (UTC)', 'Aktor asli', 'Aktor efektif', "'=SUM(1,2)"] as $value) {
            $this->assertStringContainsString($value, $csv);
        }
        $this->assertStringNotContainsString('PRIVATE_', $csv);
        $this->assertStringNotContainsString('Token API diterbitkan', $csv);
        $this->actingAs($owner)->get($status['download_url'])->assertOk()->assertDownload('log-audit-'.now()->format('Ymd').'.csv');
        $this->actingAs($other)->get($status['download_url'])->assertForbidden();
        $owner->revokePermissionTo('system.audit.export');
        $this->actingAs($owner)->get($status['download_url'])->assertForbidden();
        $this->post('/account/tables/system.audit_logs/exports', ['format' => 'csv'])->assertForbidden();
        $owner->givePermissionTo('system.audit.export');
        GlobalSetting::create(['key' => 'features.audit_logs.export', 'group' => 'features', 'type' => 'boolean', 'value' => false, 'is_editable' => true, 'is_public' => false]);
        app(SettingsValues::class)->forget();
        $this->post('/account/tables/system.audit_logs/exports', ['format' => 'csv'])->assertForbidden();
    }

    public function test_queued_export_rechecks_permissions_and_can_finish_when_still_authorized(): void
    {
        Storage::fake('local');
        Queue::fake();
        $owner = $this->actor(true);
        for ($i = 0; $i < 501; $i++) {
            $this->row($owner);
        }
        $exports = app(TableExports::class);
        $id = $exports->start($owner, TableRegistry::AUDIT_LOGS, ['format' => 'csv']);
        Queue::assertPushed(BuildTableExport::class, fn ($job) => $job->queue === 'table-exports');
        Queue::pushed(BuildTableExport::class)->first()->handle($exports);
        $this->assertSame(501, $exports->status($owner, $id)['row_count']);
        $failed = $exports->start($owner, TableRegistry::AUDIT_LOGS, ['format' => 'csv']);
        $owner->revokePermissionTo('system.audit.export');
        Queue::pushed(BuildTableExport::class)->last()->handle($exports);
        $this->assertSame('failed', Cache::get($exports->key($owner->id, $failed))['status']);
        Storage::disk('local')->assertMissing('table-exports/'.$owner->id.'/'.$failed.'.csv');
    }

    public function test_retention_protects_security_unknown_and_impersonation_even_when_marked_false(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12T12:00:00Z'));
        $actor = $this->actor();
        $old = now()->subDays(366)->utc()->toIso8601String();
        $base = ['created_at' => $old, 'module' => 'ApplicationShell', 'event' => 'tables.exported', 'context' => '{"critical":false}'];
        $eligible = $this->row($actor, $base);
        foreach (['{"critical":true}', '{}', '{"critical":null}', '{"critical":"false"}', 'null', '[]'] as $context) {
            $this->row($actor, array_replace($base, ['context' => $context]));
        }
        foreach ([['module' => 'AccessControl', 'event' => 'roles.updated'], ['event' => 'unknown.event'], ['impersonation_session_id' => (string) Str::ulid()], ['effective_actor_id' => null], ['module' => 'Identity', 'event' => 'token.created']] as $protected) {
            $this->row($actor, array_replace($base, $protected));
        }
        $boundary = $this->row($actor, array_replace($base, ['created_at' => now()->subDays(365)->utc()->toIso8601String()]));
        $result = app(PruneAuditLogs::class)->execute();
        $this->assertSame(1, $result['eligible']);
        $this->assertSame(11, $result['protected']);
        $this->assertSame(0, $result['deleted']);
        $this->artisan('nusacore:audit-logs-prune')->assertSuccessful();
        $this->artisan('nusacore:audit-logs-prune', ['--apply' => true])->assertFailed();
        $this->artisan('nusacore:audit-logs-prune', ['--apply' => true, '--dry-run' => true, '--confirm' => 'HAPUS_LOG_AUDIT_NONKRITIS'])->assertFailed();
        $this->assertDatabaseHas('audit_logs', ['id' => $eligible]);
        $this->artisan('nusacore:audit-logs-prune', ['--apply' => true, '--confirm' => 'HAPUS_LOG_AUDIT_NONKRITIS'])->assertSuccessful();
        $this->assertDatabaseMissing('audit_logs', ['id' => $eligible]);
        $this->assertDatabaseHas('audit_logs', ['id' => $boundary]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'audit_logs.pruned', 'source' => 'console']);
        $this->travelBack();
    }

    public function test_retention_uses_current_setting_and_rolls_back_if_audit_write_fails(): void
    {
        GlobalSetting::create(['key' => 'logs.audit.retention_days', 'group' => 'logs', 'type' => 'integer', 'value' => 30, 'is_editable' => true, 'is_public' => false]);
        app(SettingsValues::class)->forget();
        $actor = $this->actor();
        $id = $this->row($actor, ['created_at' => now()->subDays(31)->utc()->toIso8601String(), 'module' => 'ApplicationShell', 'event' => 'tables.exported', 'context' => '{"critical":false}']);
        DB::listen(function ($query): void {
            if (str_starts_with($query->sql, 'insert into "audit_logs"')) {
                throw new \RuntimeException('Simulasi audit gagal');
            }
        });
        try {
            app(PruneAuditLogs::class)->execute(true);
            $this->fail('Audit gagal harus membatalkan penghapusan');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi audit gagal', $e->getMessage());
        }
        $this->assertDatabaseHas('audit_logs', ['id' => $id]);
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'audit_logs.pruned')->count());
    }

    public function test_demo_seed_is_additive_idempotent_and_preserves_existing_logs_and_credentials(): void
    {
        $role = Role::create(['name' => 'pengguna-demo', 'guard_name' => 'web']);
        $demo = User::factory()->create(['email' => 'demo@nusacore.test']);
        $demo->assignRole($role);
        User::factory()->create();
        $id = $this->row($demo);
        $before = DB::table('audit_logs')->find($id);
        $password = $demo->password;
        $this->seed(AuditLogDemoSeeder::class);
        $count = DB::table('audit_logs')->count();
        $this->seed(AuditLogDemoSeeder::class);
        $this->assertSame($count, DB::table('audit_logs')->count());
        $this->assertSame(12, DB::table('audit_logs')->where('context->demo', 'like', 'TASK-018-v1:%')->count());
        $this->assertEquals($before, DB::table('audit_logs')->find($id));
        $this->assertSame($password, $demo->fresh()->password);
        $this->assertFalse($demo->fresh()->hasRole('super-admin'));
        $this->assertTrue($demo->fresh()->can('system.audit.export'));
    }
}
