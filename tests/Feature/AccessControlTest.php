<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Application\Actions\RecordAccessAudit;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Database\Seeders\AccessControlDemoSeeder;
use App\Modules\System\AccessControl\Database\Seeders\AccessControlPermissionSeeder;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlPermissionSeeder::class);
    }

    private function actor(): User
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo(Permission::where('guard_name', 'web')->get());

        return $actor;
    }

    private function role(string $name = 'Pembaca uji', array $permissions = ['system.users.view']): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);

        return $role;
    }

    private function version(Role $role): string
    {
        return app(AccessData::class)->version($role->fresh());
    }

    private function assignment(User $user): string
    {
        return app(AccessData::class)->assignmentVersion($user->fresh());
    }

    private function permission(string $name): string
    {
        return Permission::where('name', $name)->value('id');
    }

    public function test_web_workspace_requires_access_permission(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor, 'web')->get('/system/access/roles')->assertForbidden();
        $this->get('/system/access/permissions')->assertForbidden();
        $this->post('/system/access/roles', [])->assertForbidden();
        $this->get('/account/access')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Access/Effective')->has('preview.permissions', 0)->missing('preview.roles'));
    }

    public function test_role_crud_uses_registered_permissions_versions_audit_and_ulid_pivots(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor, 'web')->post('/system/access/roles', ['name' => '  Analis uji  ', 'permission_ids' => [$this->permission('system.users.view')]])->assertSessionHasNoErrors();
        $role = Role::where('name', 'Analis uji')->firstOrFail();
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $role->id);
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $role->id, 'permission_id' => $this->permission('system.users.view')]);
        $this->get('/system/access/roles/'.$role->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Access/Roles')->where('selectedRole.name', 'Analis uji')->where('selectedRole.can.update', true));
        $old = $this->version($role);
        $this->patch('/system/access/roles/'.$role->id, ['name' => 'Analis baru', 'permission_ids' => [], 'version' => $old])->assertSessionHasNoErrors();
        $this->patch('/system/access/roles/'.$role->id, ['name' => 'Usang', 'permission_ids' => [], 'version' => $old])->assertSessionHasErrors('version');
        $this->delete('/system/access/roles/'.$role->id, ['confirmation' => true, 'version' => $this->version($role)])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertSame(3, DB::table('audit_logs')->whereIn('event', ['roles.created', 'roles.updated', 'roles.deleted'])->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'roles.updated', 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id]);
    }

    public function test_invalid_guard_unknown_permissions_protected_roles_and_duplicate_names_are_denied(): void
    {
        $actor = $this->actor();
        $role = $this->role();
        $this->actingAs($actor, 'web')->post('/system/access/roles', ['name' => $role->name, 'permission_ids' => []])->assertSessionHasErrors('name');
        $this->post('/system/access/roles', ['name' => 'Salah guard', 'guard_name' => 'api', 'permission_ids' => []])->assertSessionHasErrors('guard_name');
        $legacy = Permission::create(['name' => 'legacy.secret.read', 'guard_name' => 'web']);
        $this->post('/system/access/roles', ['name' => 'Izin lama', 'permission_ids' => [$legacy->id]])->assertSessionHasErrors('permission_ids.0');
        $this->post('/system/access/roles', ['name' => 'Super-Admin', 'permission_ids' => []])->assertSessionHasErrors('name');
        $this->post('/system/access/roles', ['name' => 'Atribut palsu', 'permission_ids' => [], 'users' => [$actor->id]])->assertSessionHasErrors('users');
        $protected = Role::where('name', 'super-admin')->firstOrFail();
        $this->patch('/system/access/roles/'.$protected->id, ['name' => 'Diganti', 'permission_ids' => [], 'version' => $this->version($protected)])->assertForbidden();
        $this->delete('/system/access/roles/'.$protected->id, ['confirmation' => true, 'version' => $this->version($protected)])->assertForbidden();
        $actor->assignRole($role);
        $this->delete('/system/access/roles/'.$role->id, ['confirmation' => true, 'version' => $this->version($role)])->assertSessionHasErrors('role');
        $this->assertTrue($actor->fresh()->hasRole($role));
    }

    public function test_delegation_cannot_grant_or_modify_roles_beyond_current_authority(): void
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo(['system.roles.create', 'system.roles.update', 'system.roles.assign', 'system.users.view']);
        $higher = $this->role('Lebih tinggi', ['system.users.create']);
        $target = User::factory()->create();
        $this->actingAs($actor, 'web')->post('/system/access/roles', ['name' => 'Eskalasi', 'permission_ids' => [$this->permission('system.users.create')]])->assertSessionHasErrors('permission_ids');
        $this->patch('/system/access/roles/'.$higher->id, ['name' => 'Dipersempit', 'permission_ids' => [], 'version' => $this->version($higher)])->assertForbidden();
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$higher->id], 'version' => $this->assignment($target)])->assertSessionHasErrors('role_ids');
        $protected = Role::where('name', 'super-admin')->firstOrFail();
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$protected->id], 'version' => $this->assignment($target)])->assertSessionHasErrors('role_ids');
        $this->assertSame(0, $target->fresh()->roles()->count());
    }

    public function test_role_assignment_add_remove_replace_updates_following_bearer_request(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create();
        $first = $this->role();
        $second = $this->role('Penyunting uji', ['system.users.update']);
        $token = $target->createToken('Pengamatan izin', ['users:read'], now()->addDay())->plainTextToken;
        $this->actingAs($actor, 'web')->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$first->id], 'version' => $this->assignment($target)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('model_has_roles', ['role_id' => $first->id, 'model_id' => $target->id, 'model_type' => 'user']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users', ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->actingAs($actor, 'web')->patch('/system/users/'.$target->id.'/roles', ['mode' => 'replace', 'role_ids' => [$second->id], 'version' => $this->assignment($target)])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users', ['Authorization' => 'Bearer '.$token])->assertForbidden();
        $this->actingAs($actor, 'web')->patch('/system/users/'.$target->id.'/roles', ['mode' => 'remove', 'role_ids' => [$second->id], 'version' => $this->assignment($target)])->assertSessionHasNoErrors();
        $this->assertSame(0, $target->fresh()->roles()->count());
        $this->assertSame(3, DB::table('audit_logs')->where('event', 'roles.assigned')->count());
    }

    public function test_last_admin_role_stale_assignment_and_wrong_guard_are_protected(): void
    {
        $actor = $this->actor();
        $admin = Role::where('name', 'super-admin')->firstOrFail();
        $actor->assignRole($admin);
        // A10: peran tersembunyi dipertahankan ketika admin mengganti peran biasa.
        $this->actingAs($actor, 'web')->patch('/system/users/'.$actor->id.'/roles', ['mode' => 'replace', 'role_ids' => [], 'version' => $this->assignment($actor)])->assertSessionHasNoErrors();
        $this->assertTrue($actor->fresh()->hasRole('super-admin'));
        $target = User::factory()->create();
        $role = $this->role();
        $old = $this->assignment($target);
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$role->id], 'version' => $old])->assertSessionHasNoErrors();
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'replace', 'role_ids' => [], 'version' => $old])->assertSessionHasErrors('version');
        $foreign = Role::create(['name' => 'Penjaga lain', 'guard_name' => 'api']);
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$foreign->id], 'version' => $this->assignment($target)])->assertSessionHasErrors('role_ids');
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$role->id, $role->id], 'version' => $this->assignment($target)])->assertSessionHasErrors('input.role_ids.1');
        $this->assertTrue($actor->fresh()->hasRole('super-admin'));
    }

    public function test_effective_preview_is_private_scoped_and_reflects_current_role_permissions(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create();
        $role = $this->role();
        $target->assignRole($role);
        $this->actingAs($target, 'web')->get('/account/access')->assertInertia(fn (Assert $page) => $page->has('preview.permissions', 1)->missing('preview.roles')->missing('preview.permissions.0.reasons'));
        $this->get('/system/access/users/'.$actor->id)->assertForbidden();
        $this->actingAs($actor, 'web')->get('/system/access/users/'.$target->id)->assertInertia(fn (Assert $page) => $page->where('preview.permissions.0.name', 'system.users.view')->where('preview.roles.0', $role->name)->where('preview.permissions.0.reasons.0', $role->name)->missing('preview.user.email'));
        $this->get('/account/access?module=unknown')->assertSessionHasErrors('module');
        $this->get('/account/access?module[]=unknown')->assertSessionHasErrors('module');
        $this->patch('/system/access/roles/'.$role->id, ['name' => $role->name, 'permission_ids' => [], 'version' => $this->version($role)])->assertSessionHasNoErrors();
        $this->actingAs($target->fresh(), 'web')->get('/account/access')->assertInertia(fn (Assert $page) => $page->has('preview.permissions', 0));
    }

    public function test_sync_dry_run_is_idempotent_and_preserves_legacy_and_assignments(): void
    {
        Permission::where('name', 'system.tokens.revoke')->delete();
        $legacy = Permission::create(['name' => 'legacy.used.read', 'guard_name' => 'web']);
        $role = $this->role();
        $role->givePermissionTo($legacy);
        $before = Permission::count();
        $dry = app(SyncPermissionRegistry::class)->execute(true);
        $this->assertContains('system.tokens.revoke', $dry['added']);
        $this->assertContains($legacy->name, $dry['legacy']);
        $this->assertSame($before, Permission::count());
        $this->artisan('nusacore:permissions-sync')->assertExitCode(0);
        $this->assertSame([], app(SyncPermissionRegistry::class)->execute()['added']);
        $this->assertTrue($role->fresh()->hasPermissionTo($legacy));
        $this->assertDatabaseHas('permissions', ['id' => $legacy->id]);
    }

    public function test_access_audit_failure_rolls_back_role_and_assignment(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create();
        $role = $this->role();
        $this->mock(RecordAccessAudit::class)->shouldReceive('execute')->twice()->andThrow(new \RuntimeException('Isi rahasia tidak boleh dicatat'));
        $this->actingAs($actor, 'web')->patch('/system/access/roles/'.$role->id, ['name' => 'Dibatalkan', 'permission_ids' => [], 'version' => $this->version($role)])->assertStatus(500);
        $this->patch('/system/users/'.$target->id.'/roles', ['mode' => 'add', 'role_ids' => [$role->id], 'version' => $this->assignment($target)])->assertStatus(500);
        $this->assertSame('Pembaca uji', $role->fresh()->name);
        $this->assertSame(0, $target->fresh()->roles()->count());
    }

    public function test_tables_views_demo_and_api_boundaries_remain_safe(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor, 'web')->get('/system/access/roles')->assertOk();
        foreach (['search=ab', 'sort=password', 'columns[]=password'] as $query) {
            $this->getJson('/system/access/roles?'.$query)->assertUnprocessable();
        }
        $this->post('/account/tables/system.roles/views', ['name' => 'Peran saya', 'is_default' => true, 'definition' => ['sort' => 'name']])->assertSessionHasNoErrors();
        $this->get('/system/access/permissions')->assertInertia(fn (Assert $page) => $page->component('System/Access/Permissions')->has('table.data', 10));
        $this->post('/account/tables/system.roles/exports', ['format' => 'csv'])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/roles')->assertUnauthorized();
        $this->postJson('/api/v1/roles', [])->assertStatus(405);
        $demo = User::factory()->create(['email' => 'demo@nusacore.test']);
        $demo->assignRole(Role::create(['name' => 'pengguna-demo', 'guard_name' => 'web']));
        $password = $demo->password;
        $this->seed(AccessControlDemoSeeder::class);
        $count = Role::count();
        Role::where('name', 'Pembaca pengguna')->firstOrFail()->syncPermissions([]);
        $this->seed(AccessControlDemoSeeder::class);
        $this->assertSame($count, Role::count());
        $this->assertSame($password, $demo->fresh()->password);
        $this->assertFalse($demo->fresh()->hasRole('super-admin'));
        $this->assertTrue($demo->fresh()->can('system.roles.view'));
        $this->assertSame(0, Role::where('name', 'Pembaca pengguna')->firstOrFail()->permissions()->count());
    }

    public function test_workspace_preview_matches_real_permissions_and_protects_user_identity(): void
    {
        $actor = $this->actor();
        $role = $this->role('Pratinjau terbatas');
        $inactive = User::factory()->create(['is_active' => false]);
        $inactive->assignRole($role);
        $this->actingAs($actor, 'web')->get('/system/access/roles/'.$role->id.'?preview_role='.$role->id)
            ->assertInertia(fn (Assert $page) => $page->where('accessPreview.mode', 'role')->where('accessPreview.target', $role->id)
                ->where('accessPreview.permissions.0.name', 'system.users.view')->has('summary.assignments'));
        $this->get('/system/access/roles?preview_mode=user&preview_user='.$inactive->id)
            ->assertInertia(fn (Assert $page) => $page->where('accessPreview.active', false)->has('accessPreview.permissions', 0)
                ->missing('accessPreview.options.0.email'));
        $this->getJson('/system/access/roles?preview_role[]=bad')->assertUnprocessable();
        $this->getJson('/system/access/roles?preview_search=ab')->assertUnprocessable();
        $foreign = Role::create(['name' => 'Bukan Web', 'guard_name' => 'api']);
        $this->get('/system/access/roles?preview_role='.$foreign->id)->assertNotFound();
        $limited = User::factory()->create();
        $limited->givePermissionTo('system.roles.view');
        $this->actingAs($limited, 'web')->get('/system/access/roles?preview_mode=user')->assertForbidden();
        $this->get('/system/access/roles?preview_role='.$role->id)->assertInertia(fn (Assert $page) => $page->where('accessPreview.canPreviewUsers', false));
    }
}
