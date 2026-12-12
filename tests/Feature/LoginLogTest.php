<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Core\Tables\BuildTableExport;
use App\Core\Tables\SavedTableView;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\LoginLog\Application\Actions\PruneLoginLogs;
use App\Modules\System\LoginLog\Application\Actions\RecordLoginOutcome;
use App\Modules\System\LoginLog\Database\Seeders\LoginLogDemoSeeder;
use App\Modules\System\LoginLog\Database\Seeders\LoginLogPermissionSeeder;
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

class LoginLogTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LoginLogPermissionSeeder::class);
    }

    private function actor(bool $sensitive = false, bool $export = false): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system.login_logs.view');
        if ($sensitive) {
            $user->givePermissionTo('system.login_logs.view_sensitive');
        }
        if ($export) {
            $user->givePermissionTo('system.login_logs.export');
        }

        return $user;
    }

    private function row(array $values = []): string
    {
        $id = (string) Str::ulid();
        DB::table('login_logs')->insert(array_replace(['id' => $id, 'user_id' => null, 'identifier_masked' => 'r***@***',
            'outcome' => 'failure', 'source' => 'web', 'ip_address' => '192.0.2.99', 'user_agent' => 'Chrome/140 secret-agent',
            'occurred_at' => now()->subHour()->utc()->toIso8601String(), 'context' => json_encode(['critical' => true, 'secret' => 'hidden-context'])], $values));

        return $id;
    }

    public function test_workspace_denies_unprivileged_readers(): void
    {
        $this->actingAs(User::factory()->create())->get('/system/login-logs')->assertForbidden();
    }

    public function test_access_checks_cover_partial_requests_sensitive_fields_and_disabled_module(): void
    {
        $this->get('/system/login-logs')->assertRedirect('/login');
        $actor = $this->actor();
        $id = $this->row();
        $this->actingAs($actor)->get('/system/login-logs')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('System/LoginLogs/Index')->has('table.data', 1)->missing('table.data.0.ip_address')->missing('table.data.0.user_agent')
            ->missing('table.data.0.context')->where('table.can.export', false));
        $this->getJson('/system/login-logs?columns[]=occurred_at&columns[]=identity&columns[]=ip_address')->assertUnprocessable();
        $actor->givePermissionTo('system.login_logs.view_sensitive');
        $this->get('/system/login-logs/'.$id)->assertInertia(fn (Assert $p) => $p->component('System/LoginLogs/Show')
            ->where('log.ip_address', '192.0.2.0')->where('log.user_agent', 'Chrome')->missing('log.context'));
        $actor->revokePermissionTo('system.login_logs.view');
        $this->get('/system/login-logs', ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'System/LoginLogs/Index', 'X-Inertia-Partial-Data' => 'tableExport', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/'))])->assertForbidden();
        $actor->givePermissionTo('system.login_logs.view');
        $manifests = app(ModuleAvailability::class)->manifests();
        $manifests['system.login-log']['enabled'] = false;
        $this->partialMock(ModuleAvailability::class)->shouldReceive('manifests')->andReturn($manifests);
        $this->get('/system/login-logs/'.$id)->assertForbidden();
    }

    public function test_authentication_writer_masks_secrets_and_preserves_utc_for_all_outcomes(): void
    {
        DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
        $this->travelTo(Carbon::parse('2026-12-12T12:00:00Z'));
        $request = Request::create('/login', 'POST', ['email' => 'rahasiapanjang@example.test', 'password' => 'do-not-store'], [], [], ['REMOTE_ADDR' => '192.0.2.99', 'HTTP_USER_AGENT' => 'Mozilla Chrome/140 session-secret']);
        foreach (['success', 'failure', 'blocked', 'logout'] as $outcome) {
            $id = app(RecordLoginOutcome::class)->execute($outcome, 'rahasiapanjang@example.test', null, $request);
            $row = DB::table('login_logs')->find($id);
            $this->assertTrue(Str::isUlid($id));
            $this->assertSame('r***@***', $row->identifier_masked);
            $this->assertSame('192.0.2.0', $row->ip_address);
            $this->assertSame('Chrome', $row->user_agent);
            $this->assertTrue(json_decode($row->context, true)['critical']);
            $this->assertSame('2026-12-12T12:00:00+00:00', Carbon::parse($row->occurred_at)->utc()->toIso8601String());
            $this->assertStringNotContainsString('do-not-store', json_encode($row));
            $this->assertStringNotContainsString('session-secret', json_encode($row));
        }
        $this->travelBack();
    }

    public function test_table_filters_sort_page_literal_search_and_hidden_failed_identity(): void
    {
        $actor = $this->actor();
        $known = User::factory()->create(['name' => 'Nama Rahasia']);
        $this->row(['user_id' => $known->id, 'outcome' => 'failure']);
        $this->actingAs($actor)->get('/system/login-logs?search=Rahasia')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 0));
        $this->get('/system/login-logs')->assertInertia(fn (Assert $p) => $p->where('table.data.0.user_id', null)->where('table.data.0.identity', 'r***@***'));
        for ($i = 0; $i < 12; $i++) {
            $this->row(['user_id' => $known->id, 'outcome' => 'success', 'occurred_at' => now()->subMinutes($i + 1)->utc()->toIso8601String()]);
        }
        $this->row(['outcome' => 'blocked', 'occurred_at' => now()->subDays(31)->utc()->toIso8601String()]);
        $this->get('/system/login-logs?filters[outcome]=success&filters[user]='.$known->id.'&filters[source]=web&page=99&sort=occurred_at&direction=desc')
            ->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 12)->where('table.meta.current_page', 2)->has('table.data', 2)
                ->where('summary.success', 12)->where('summary.failure', 1)->where('summary.users', 1));
        $this->get('/system/login-logs?filters[period]=90&filters[outcome]=blocked')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1));
        $known->update(['name' => 'Target 50%_']);
        $this->get('/system/login-logs?search=50%25_')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 12));
        foreach (['search=ab', 'sort=password', 'filters[period]=999', 'per_page=999'] as $query) {
            $this->getJson('/system/login-logs?'.$query)->assertUnprocessable();
        }
    }

    public function test_saved_view_is_private_restores_revoked_columns_and_detail_back_link_is_local(): void
    {
        $owner = $this->actor(true);
        $other = $this->actor();
        $id = $this->row();
        $base = '/account/tables/system.login_logs/views';
        $this->actingAs($owner)->post($base, ['name' => 'Gagal', 'is_default' => true, 'definition' => ['filters' => ['outcome' => 'failure'], 'columns' => ['occurred_at', 'identity', 'ip_address']]])->assertSessionHasNoErrors();
        $view = SavedTableView::where('owner_user_id', $owner->id)->sole();
        $owner->revokePermissionTo('system.login_logs.view_sensitive');
        $this->get('/system/login-logs')->assertInertia(fn (Assert $p) => $p->where('table.view_id', $view->id)->where('table.state.columns', ['occurred_at', 'identity'])->missing('table.data.0.ip_address'));
        $this->get('/system/login-logs/'.$id.'?filters[outcome]=failure&page=2&return_to=https://evil.test')->assertInertia(fn (Assert $p) => $p
            ->where('backUrl', route('login-logs.index', ['filters' => ['outcome' => 'failure'], 'page' => '2'])));
        $this->actingAs($other)->get('/system/login-logs?view='.$view->id)->assertNotFound();
        $this->patch($base.'/'.$view->id, ['name' => 'Curian', 'definition' => ['filters' => ['outcome' => 'failure']]])->assertNotFound();
    }

    public function test_csv_filters_privacy_formula_guard_owner_and_revoked_sensitive_permission(): void
    {
        Storage::fake('local');
        $owner = $this->actor(true, true);
        $other = $this->actor(true, true);
        $subject = User::factory()->create(['name' => '=SUM(1,2)']);
        $this->row(['user_id' => $subject->id, 'outcome' => 'success']);
        $this->row(['outcome' => 'blocked']);
        $exports = app(TableExports::class);
        $id = $exports->start($owner, TableRegistry::LOGIN_LOGS, ['format' => 'csv', 'filters' => ['outcome' => 'success'], 'columns' => ['occurred_at', 'identity', 'ip_address', 'outcome']]);
        $status = $exports->status($owner, $id);
        $this->assertSame('ready', $status['status']);
        $this->assertSame(1, $status['row_count']);
        $csv = Storage::disk('local')->get('table-exports/'.$owner->id.'/'.$id.'.csv');
        $this->assertStringContainsString("'=SUM(1,2)", $csv);
        $this->assertStringContainsString('Waktu (UTC)', $csv);
        $this->assertStringContainsString('192.0.2.0', $csv);
        $this->assertStringNotContainsString('hidden-context', $csv);
        $this->assertStringNotContainsString('Diblokir', $csv);
        $this->actingAs($owner)->get($status['download_url'])->assertOk()->assertDownload();
        $this->actingAs($other)->get($status['download_url'])->assertForbidden();
        $owner->revokePermissionTo('system.login_logs.view_sensitive');
        $this->actingAs($owner)->get($status['download_url'])->assertForbidden();
        $this->postJson('/account/tables/system.login_logs/exports', ['format' => 'csv', 'columns' => ['occurred_at', 'identity', 'ip_address']])->assertUnprocessable();
        GlobalSetting::create(['key' => 'features.login_logs.export', 'group' => 'features', 'type' => 'boolean', 'value' => false, 'is_editable' => true, 'is_public' => false]);
        app(SettingsValues::class)->forget();
        $this->post('/account/tables/system.login_logs/exports', ['format' => 'csv'])->assertForbidden();
    }

    public function test_queued_log_export_rechecks_permissions_before_writing_any_file(): void
    {
        Storage::fake('local');
        Queue::fake();
        $owner = $this->actor(true, true);
        $rows = [];
        for ($i = 0; $i < 501; $i++) {
            $rows[] = ['id' => (string) Str::ulid(), 'identifier_masked' => 'q***@***', 'outcome' => 'success', 'source' => 'web', 'occurred_at' => now()->subMinute()->utc()->toIso8601String(), 'context' => '{}'];
        }
        DB::table('login_logs')->insert($rows);
        $exports = app(TableExports::class);
        $id = $exports->start($owner, TableRegistry::LOGIN_LOGS, ['format' => 'csv']);
        Queue::assertPushed(BuildTableExport::class, fn ($job) => $job->queue === 'table-exports');
        $this->assertSame('queued', $exports->status($owner, $id)['status']);
        Queue::pushed(BuildTableExport::class)->first()->handle($exports);
        $this->assertSame(501, $exports->status($owner, $id)['row_count']);
        $id2 = $exports->start($owner, TableRegistry::LOGIN_LOGS, ['format' => 'csv']);
        $owner->revokePermissionTo('system.login_logs.export');
        Queue::pushed(BuildTableExport::class)->last()->handle($exports);
        $this->assertSame('failed', Cache::get($exports->key($owner->id, $id2))['status']);
        Storage::disk('local')->assertMissing('table-exports/'.$owner->id.'/'.$id2.'.csv');
    }

    public function test_retention_dry_run_confirmation_boundary_and_unknown_critical_are_protected(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12T12:00:00Z'));
        $old = now()->subDays(181)->utc()->toIso8601String();
        $eligible = $this->row(['occurred_at' => $old, 'context' => '{"critical":false}']);
        foreach (['{"critical":true}', '{}', '{"critical":null}', '{"critical":"false"}', 'null', '[]'] as $context) {
            $this->row(['occurred_at' => $old, 'context' => $context]);
        }
        $boundary = $this->row(['occurred_at' => now()->subDays(180)->utc()->toIso8601String(), 'context' => '{"critical":false}']);
        $action = app(PruneLoginLogs::class);
        $result = $action->execute();
        $this->assertSame(1, $result['eligible']);
        $this->assertSame(6, $result['protected']);
        $this->assertSame(0, $result['deleted']);
        $this->artisan('nusacore:login-logs-prune')->assertSuccessful();
        $this->artisan('nusacore:login-logs-prune', ['--apply' => true])->assertFailed();
        $this->assertDatabaseHas('login_logs', ['id' => $eligible]);
        $this->artisan('nusacore:login-logs-prune', ['--apply' => true, '--confirm' => 'HAPUS_LOG_MASUK_NONKRITIS'])->assertSuccessful();
        $this->assertDatabaseMissing('login_logs', ['id' => $eligible]);
        $this->assertDatabaseHas('login_logs', ['id' => $boundary]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login_logs.pruned', 'source' => 'console']);
        $this->assertSame(7, DB::table('login_logs')->count());
        $this->travelBack();
    }

    public function test_retention_uses_current_setting_and_rolls_back_when_audit_fails(): void
    {
        GlobalSetting::create(['key' => 'logs.login.retention_days', 'group' => 'logs', 'type' => 'integer', 'value' => 30, 'is_editable' => true, 'is_public' => false]);
        app(SettingsValues::class)->forget();
        $id = $this->row(['occurred_at' => now()->subDays(31)->utc()->toIso8601String(), 'context' => '{"critical":false}']);
        DB::listen(function ($query): void {
            if (str_starts_with($query->sql, 'insert into "audit_logs"')) {
                throw new \RuntimeException('Simulasi audit gagal');
            }
        });
        try {
            app(PruneLoginLogs::class)->execute(true);
            $this->fail('Mutasi harus dibatalkan bila audit gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi audit gagal', $e->getMessage());
        }
        $this->assertDatabaseHas('login_logs', ['id' => $id]);
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'login_logs.pruned')->count());
    }

    public function test_demo_seed_is_additive_idempotent_and_preserves_credentials_and_existing_logs(): void
    {
        $role = Role::create(['name' => 'pengguna-demo', 'guard_name' => 'web']);
        $demo = User::factory()->create(['email' => 'demo@nusacore.test']);
        $demo->assignRole($role);
        $hash = $demo->password;
        $old = $this->row();
        $before = DB::table('login_logs')->find($old);
        $this->seed(LoginLogDemoSeeder::class);
        $this->seed(LoginLogDemoSeeder::class);
        $this->assertSame(13, DB::table('login_logs')->count());
        $this->assertEquals($before, DB::table('login_logs')->find($old));
        $this->assertSame($hash, $demo->refresh()->password);
        $this->assertFalse($demo->hasRole('super-admin'));
        $this->assertTrue($demo->can('system.login_logs.view_sensitive'));
        $this->assertSame(1, User::count());
        $this->assertSame(1, GlobalSetting::where('key', 'features.login_logs.export')->count());
    }
}
