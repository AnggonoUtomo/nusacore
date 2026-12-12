<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleNavigation;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableRegistry;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\ModuleRegistry\Database\Seeders\ModuleHealthDemoSeeder;
use App\Modules\System\ModuleRegistry\Database\Seeders\ModuleHealthPermissionSeeder;
use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\SystemHealth\Infrastructure\DiagnosticEvidence;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ModuleHealthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleHealthPermissionSeeder::class);
        Http::fake(['*' => Http::response(['status' => 'OK'])]);
        Process::fake(['*' => Process::result(output: "v24.12.0\n")]);
    }

    protected function prepareCookiesForRequest(): array
    {
        $this->withCookie(config('session.cookie'), app('session')->getId());

        return parent::prepareCookiesForRequest();
    }

    private function actor(array $permissions = ['system.modules.view', 'system.health.view']): User
    {
        $u = User::factory()->create();
        $u->givePermissionTo($permissions);

        return $u;
    }

    private function evidence(): DiagnosticEvidence
    {
        $e = new class extends DiagnosticEvidence
        {
            public array $records = [];

            public ?int $schedulerAt = null;

            public function json(string $name): ?array
            {
                return $this->records[$name] ?? null;
            }

            public function scheduler(): ?int
            {
                return $this->schedulerAt;
            }
        };
        app()->instance(DiagnosticEvidence::class, $e);

        return $e;
    }

    public function test_operator_workspaces_require_permission(): void
    {
        $this->get('/system/modules')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/system/modules')->assertForbidden();
        $this->get('/system/health')->assertForbidden();
    }

    public function test_registry_is_filtered_paginated_and_omits_internal_metadata(): void
    {
        $u = $this->actor();
        $this->actingAs($u)->get('/system/modules')->assertInertia(fn (Assert $p) => $p->component('System/Modules/Index')->where('summary.modules', 11)->where('table.meta.total', 11)->has('table.data', 10)->where('table.can.export', false)->missing('table.data.0.providers')->missing('table.data.0.routes'));
        $this->get('/system/modules?search=Pengguna')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1)->where('table.data.0.key', 'system.user-management'));
        $this->get('/system/modules?filters[namespace]=Core')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 2));
        $this->getJson('/system/modules?search=aa')->assertUnprocessable();
        $this->getJson('/system/modules?sort=providers')->assertUnprocessable();
        $this->post('/account/tables/system.modules/exports', ['format' => 'csv'])->assertNotFound();
    }

    public function test_registry_views_are_private_and_seeder_is_idempotent(): void
    {
        $u = $this->actor();
        $view = app(SavedTableViews::class)->save($u, TableRegistry::MODULES, ['name' => 'Modul saya', 'is_default' => true, 'definition' => ['search' => 'Pengguna']]);
        $this->actingAs($u)->get('/system/modules')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1)->where('table.view_id', $view->id));
        $this->actingAs($this->actor())->get('/system/modules?view='.$view->id)->assertNotFound();
        $before = DB::table('permissions')->count();
        $this->seed(ModuleHealthDemoSeeder::class);
        $this->seed(ModuleHealthDemoSeeder::class);
        $this->assertSame($before, DB::table('permissions')->count());
        $this->assertSame(0, DB::table('impersonation_sessions')->count());
    }

    public function test_disabled_dependency_removes_navigation_permissions_and_denies_direct_url(): void
    {
        $u = $this->actor(['system.users.view', 'system.modules.view', 'system.health.view']);
        $definitions = app(ModuleCatalog::class)->all();
        $definitions['system.user-management']['enabled'] = false;
        app()->instance(ModuleAvailability::class, new class($definitions) extends ModuleAvailability
        {
            public function __construct(private array $items) {}

            public function manifests(): array
            {
                return $this->items;
            }
        });
        $this->assertSame([], app(ModuleNavigation::class)->for($u));
        $this->assertSame([], app(PermissionRegistry::class)->definitions());
        $this->actingAs($u)->get('/system/users')->assertForbidden();
        $this->get('/system/health')->assertForbidden();
    }

    public function test_diagnostics_report_real_evidence_and_reject_missing_stale_future_or_wrong_worker(): void
    {
        $e = $this->evidence();
        $probe = app(SystemDiagnostics::class);
        $rows = collect($probe->inspect()['checks'])->keyBy('key');
        foreach (['backup', 'queue', 'scheduler'] as $key) {
            $this->assertSame('warning', $rows[$key]['status']);
        }
        config(['queue.default' => 'database']);
        $e->schedulerAt = time();
        $e->records = ['queue-heartbeat' => ['connection' => 'database', 'queue' => 'table-exports', 'observed_at' => time()], 'backup-verification' => ['restore_tested' => true, 'backup_sha256' => str_repeat('a', 64), 'database_fingerprint' => hash('sha256', config('database.connections.pgsql.database')), 'verified_at' => time()]];
        $rows = collect($probe->inspect()['checks'])->keyBy('key');
        foreach (['database', 'ssr', 'queue', 'scheduler', 'backup'] as $key) {
            $this->assertSame('healthy', $rows[$key]['status']);
        }
        foreach ([time() - 181, time() + 30] as $bad) {
            $e->records['queue-heartbeat']['observed_at'] = $bad;
            $e->schedulerAt = $bad;
            $rows = collect($probe->inspect()['checks'])->keyBy('key');
            $this->assertSame('warning', $rows['queue']['status']);
            $this->assertSame('warning', $rows['scheduler']['status']);
        }
        $e->records['queue-heartbeat'] = ['connection' => 'database', 'queue' => 'another-app', 'observed_at' => time()];
        $e->records['backup-verification']['database_fingerprint'] = 'wrong';
        $rows = collect($probe->inspect()['checks'])->keyBy('key');
        $this->assertSame('warning', $rows['queue']['status']);
        $this->assertSame('warning', $rows['backup']['status']);
    }

    public function test_probe_errors_are_safe_and_do_not_leak_raw_configuration(): void
    {
        $this->evidence();
        DB::shouldReceive('connection')->once()->andThrow(new \RuntimeException('rahasia-koneksi-jangan-bocor'));
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['password' => 'rahasia-http'], 500)]);
        Process::fake(['*' => Process::result(output: 'rahasia-proses')]);
        $report = app(SystemDiagnostics::class)->inspect();
        $rows = collect($report['checks'])->keyBy('key');
        $this->assertSame('critical', $rows['database']['status']);
        $this->assertSame('warning', $rows['ssr']['status']);
        $this->assertStringNotContainsString('rahasia-', json_encode($report));
        $this->assertStringNotContainsString(config('app.key'), json_encode($report));
    }

    public function test_invalid_backup_and_worker_evidence_remain_unknown(): void
    {
        config(['queue.default' => 'database']);
        $e = $this->evidence();
        $e->records['queue-heartbeat'] = ['connection' => 'database', 'queue' => [], 'observed_at' => time()];
        $base = ['restore_tested' => true, 'backup_sha256' => str_repeat('a', 64), 'database_fingerprint' => hash('sha256', config('database.connections.pgsql.database')), 'verified_at' => time()];
        foreach ([['verified_at' => time() + 30], ['verified_at' => time() - 8 * 86400], ['restore_tested' => false], ['backup_sha256' => 'bad'], ['database_fingerprint' => []]] as $invalid) {
            $e->records['backup-verification'] = array_replace($base, $invalid);
            $rows = collect(app(SystemDiagnostics::class)->inspect()['checks'])->keyBy('key');
            $this->assertSame('warning', $rows['backup']['status']);
            $this->assertSame('warning', $rows['queue']['status']);
        }
    }

    public function test_explicit_export_worker_is_detected_even_when_default_queue_is_sync(): void
    {
        config(['queue.default' => 'sync']);
        $e = $this->evidence();
        $e->records['queue-heartbeat'] = ['connection' => 'database', 'queue' => 'table-exports', 'observed_at' => time()];
        $rows = collect(app(SystemDiagnostics::class)->inspect()['checks'])->keyBy('key');
        $this->assertSame('healthy', $rows['queue']['status']);
    }

    public function test_snapshot_reuses_only_short_lived_cache_and_recovers_from_cache_failure(): void
    {
        $probe = new class extends SystemDiagnostics
        {
            public int $runs = 0;

            public function inspect(): array
            {
                $this->runs++;

                return ['checked_at' => now()->toIso8601String(), 'cache_seconds' => 15];
            }
        };
        $this->assertSame($probe->snapshot(), $probe->snapshot());
        $this->assertSame(1, $probe->runs);
        $this->travel(16)->seconds();
        $probe->snapshot();
        $this->assertSame(2, $probe->runs);
        $this->travelBack();
        Cache::shouldReceive('remember')->once()->andThrow(new \RuntimeException('rahasia-cache'));
        $this->assertSame(0, $probe->snapshot()['cache_seconds']);
    }

    public function test_health_is_read_only_permission_checked_on_partial_and_doctor_shares_checks(): void
    {
        $this->evidence();
        $u = $this->actor();
        $before = array_map(fn ($table) => DB::table($table)->count(), ['audit_logs', 'global_settings', 'users', 'jobs', 'personal_access_tokens']);
        $this->actingAs($u)->get('/system/health')->assertInertia(fn (Assert $p) => $p->component('System/SystemHealth/Index')->has('diagnostics.checks', 9)->where('diagnostics.cache_seconds', 15)->missing('diagnostics.connection'));
        $u->revokePermissionTo('system.health.view');
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()), 'X-Inertia-Partial-Component' => 'System/SystemHealth/Index', 'X-Inertia-Partial-Data' => 'diagnostics'])->get('/system/health')->assertForbidden();
        $this->flushHeaders();
        $this->post('/system/health')->assertStatus(405);
        $this->assertSame($before, array_map(fn ($table) => DB::table($table)->count(), ['audit_logs', 'global_settings', 'users', 'jobs', 'personal_access_tokens']));
        $this->artisan('nusacore:doctor')->expectsOutputToContain('Pemeriksaan hanya baca')->assertSuccessful();
        $this->get('/api/v1/modules')->assertUnauthorized();
        $this->get('/api/v1/health')->assertUnauthorized();
    }

    public function test_diagnostics_and_its_navigation_are_denied_during_impersonation(): void
    {
        $o = $this->actor(['system.impersonation.start', 'system.health.view', 'system.modules.view']);
        $t = $this->actor();
        $this->actingAs($o)->withSession([Auth::guard('web')->getName() => $o->id])->post('/system/impersonation', ['target_user_id' => $t->id, 'reason' => 'Menguji pembatasan diagnostik', 'mode' => 'read_only'])->assertRedirect('/dashboard');
        $this->get('/system/health')->assertForbidden();
        $this->get('/system/modules')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $t->id)->where('auth.permissions', ['system.modules.view'])->where('ui.navigation', fn ($items) => ! collect($items)->contains('route', 'health.index')));
    }

    public function test_stop_remains_available_when_impersonation_module_is_disabled(): void
    {
        $o = $this->actor(['system.impersonation.start']);
        $t = User::factory()->create();
        $this->actingAs($o)->withSession([Auth::guard('web')->getName() => $o->id])->post('/system/impersonation', ['target_user_id' => $t->id, 'reason' => 'Menguji penghentian saat modul ditutup', 'mode' => 'read_only'])->assertRedirect('/dashboard');
        app()->instance(ModuleAvailability::class, new class extends ModuleAvailability
        {
            public function active(string $key, array $visited = []): bool
            {
                return $key !== 'system.impersonation' && parent::active($key, $visited);
            }
        });
        $this->post('/system/impersonation/stop')->assertRedirect('/dashboard');
        $this->assertFalse(session()->has(StartImpersonation::MARKER));
        $this->assertNotNull(DB::table('impersonation_sessions')->value('ended_at'));
    }
}
