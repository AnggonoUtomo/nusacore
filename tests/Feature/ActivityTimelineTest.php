<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Queries\OwnActivityTimeline;
use App\Modules\System\AuditLog\Database\Seeders\ActivityDemoSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityTimelineTest extends TestCase
{
    use DatabaseTransactions;

    private function allow(User $user): void
    {
        $user->givePermissionTo(Permission::findOrCreate('system.audit.view', 'web'));
    }

    private function record(User $original, User $effective, string $event = 'token.created', array $values = [], ?string $session = null): string
    {
        $id = (string) Str::ulid();
        DB::table('audit_logs')->insert(['id' => $id, 'actor_id' => $original->id, 'effective_actor_id' => $effective->id,
            'impersonation_session_id' => $session, 'source' => 'web', 'module' => 'Identity', 'event' => $event,
            'subject_type' => 'personal_access_token', 'subject_id' => (string) Str::ulid(), 'old_values' => json_encode(['password' => 'PRIVATE_OLD']),
            'new_values' => json_encode($values), 'context' => json_encode(['reason' => 'PRIVATE_REASON', 'ip' => 'PRIVATE_IP']), 'created_at' => now()]);

        return $id;
    }

    public function test_dashboard_denies_activity_without_permission_and_refreshes_revocation_on_partial_response(): void
    {
        $user = User::factory()->create();
        $this->record($user, $user);
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('activity.state', 'forbidden')->has('activity.data', 0));
        $this->allow($user);
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('activity.state', 'ready')->has('activity.data', 1)->where('auth.permissions', ['system.audit.view']));
        $user->revokePermissionTo('system.audit.view');
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/')),
            'X-Inertia-Partial-Component' => 'System/Dashboard', 'X-Inertia-Partial-Data' => 'activity'])->get('/dashboard')
            ->assertJsonPath('props.activity.data', [])->assertJsonPath('props.activity.state', 'forbidden')->assertJsonPath('props.auth.permissions', []);
    }

    public function test_real_two_actor_events_are_scoped_and_sensitive_values_are_not_serialized(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik']);
        $operator = User::factory()->create(['name' => 'Operator']);
        $other = User::factory()->create();
        $this->allow($owner);
        $id = $this->record($operator, $owner, values: ['abilities' => ['profile:read', 'PRIVATE_ABILITY'], 'password' => 'PRIVATE_PASSWORD', 'token' => 'PRIVATE_TOKEN'], session: (string) Str::ulid());
        $this->record($other, $other);
        $this->record($owner, $owner, 'PRIVATE_EVENT');
        $result = app(OwnActivityTimeline::class)->for($owner);
        $this->assertCount(1, $result['data']);
        $row = $result['data'][0];
        $this->assertSame($id, $row['id']);
        $this->assertSame('Operator', $row['original_actor']['name']);
        $this->assertSame('Pemilik', $row['effective_actor']['name']);
        $this->assertTrue($row['impersonation']);
        $this->assertTrue($row['actors_differ']);
        $this->assertStringNotContainsString('PRIVATE_', json_encode($result));
        $this->assertStringNotContainsString('impersonation_session_id', json_encode($result));
        $this->assertSame(3, DB::table('audit_logs')->count());
    }

    public function test_limit_order_invalid_changes_and_inactive_accounts_are_safe(): void
    {
        $owner = User::factory()->create();
        $this->allow($owner);
        for ($i = 0; $i < 13; $i++) {
            $this->record($owner, $owner, values: ['abilities' => 'PRIVATE_BAD_ARRAY', 'expires_at' => 'PRIVATE_BAD_DATE']);
        }
        $result = app(OwnActivityTimeline::class)->for($owner);
        $this->assertCount(10, $result['data']);
        $this->assertTrue($result['has_more']);
        $this->assertSame([], $result['data'][0]['changes']);
        $ids = array_column($result['data'], 'id');
        $sorted = $ids;
        rsort($sorted);
        $this->assertSame($sorted, $ids);
        $owner->is_active = false;
        $this->assertSame('forbidden', app(OwnActivityTimeline::class)->for($owner)['state']);
        $owner->is_active = true;
        $owner->deleted_at = now();
        $this->assertSame('forbidden', app(OwnActivityTimeline::class)->for($owner)['state']);
    }

    public function test_demo_permission_seed_is_idempotent_protected_and_never_runs_in_production(): void
    {
        $demo = User::factory()->create(['email' => 'demo@nusacore.test']);
        $demo->assignRole(Role::firstOrCreate(['name' => 'pengguna-demo', 'guard_name' => 'web']));
        $ordinary = User::factory()->create();
        $hash = $demo->password;
        $this->seed(ActivityDemoSeeder::class);
        $this->seed(ActivityDemoSeeder::class);
        $this->assertSame(1, Permission::where('name', 'system.audit.view')->count());
        $this->assertTrue($demo->fresh()->can('system.audit.view'));
        $this->assertFalse($ordinary->fresh()->can('system.audit.view'));
        $this->assertSame($hash, $demo->fresh()->password);
        $this->assertSame(0, DB::table('audit_logs')->count());
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->expectException(\LogicException::class);
            (new ActivityDemoSeeder)->run();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_known_changes_are_allowlisted_and_denial_never_reads_the_audit_table(): void
    {
        $owner = User::factory()->create();
        DB::enableQueryLog();
        $this->assertSame('forbidden', app(OwnActivityTimeline::class)->for($owner)['state']);
        $this->assertCount(0, array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], 'audit_logs')));
        DB::disableQueryLog();
        $this->allow($owner);
        $this->assertSame([], app(OwnActivityTimeline::class)->for($owner)['data']);
        $this->record($owner, $owner, 'token.revoked', ['name' => 'PRIVATE_NAME']);
        $this->record($owner, $owner, 'notifications.marked_read', ['read' => true, 'message' => 'PRIVATE_MESSAGE']);
        $this->record($owner, $owner, 'tables.exported', ['format' => 'csv', 'row_count' => 24, 'columns' => ['PRIVATE_COLUMN']]);
        $result = app(OwnActivityTimeline::class)->for($owner);
        $this->assertCount(3, $result['data']);
        $this->assertStringNotContainsString('PRIVATE_', json_encode($result));
        $changes = array_merge(...array_column($result['data'], 'changes'));
        $this->assertContains('24', array_column($changes, 'after'));
        $this->assertContains('Sudah dibaca', array_column($changes, 'after'));
        $this->assertContains('Dicabut', array_column($changes, 'after'));
    }
}
