<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Application\Actions\RecordAccessAudit;
use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Application\Queries\EffectivePermissions;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Application\Actions\CreateFirstAdministrator;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SystemApiTestCase;

class SystemRolesTest extends SystemApiTestCase
{
    private function system(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'super-system', 'guard_name' => 'web']));

        return $user;
    }

    private function admin(): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        return $user;
    }

    public function test_developer_has_all_registered_permissions_without_bypassing_object_policies(): void
    {
        $user = $this->system();
        foreach (array_keys(app(PermissionRegistry::class)->definitions()) as $permission) {
            $this->assertTrue($user->can($permission), $permission);
        }
        $this->assertFalse($user->can('unregistered.secret'));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $user));
        $this->assertFalse(Gate::forUser($user)->allows('update', $user->roles->first()));
        $this->assertCount(29, app(EffectivePermissions::class)->for($user, $user)['permissions']);
        $user->forceFill(['is_active' => false])->save();
        $this->assertFalse($user->fresh()->can('system.users.view'));
    }

    public function test_reserved_roles_are_hidden_from_admin_and_ordinary_user_before_pagination(): void
    {
        $admin = $this->admin();
        $developer = $this->system();
        $ordinary = $this->actor(['system.roles.view', 'system.permissions.view', 'system.roles.assign', 'system.users.view']);
        $role = Role::create(['name' => 'Pembaca terlihat', 'guard_name' => 'web']);
        foreach ([$admin, $ordinary] as $actor) {
            $this->actingAs($actor, 'web')->get('/system/access/roles')->assertOk()->assertInertia(fn (Assert $page) => $page
                ->has('table.data', 1)->where('table.meta.total', 1)->where('summary.roles', 1)->where('summary.assignments', 0)
                ->where('accessPreview.options.0.name', $role->name));
            foreach (['super-admin', 'super-system'] as $name) {
                $hidden = Role::where('name', $name)->firstOrFail();
                $this->actingAs($actor->fresh(), 'web')->get('/system/access/roles/'.$hidden->id)->assertNotFound();
                $this->get('/system/access/roles?preview_role='.$hidden->id)->assertNotFound();
                $this->api('/roles/'.$hidden->id, $this->token($actor, ['roles:read']))->assertNotFound();
            }
            $this->api('/roles', $this->token($actor, ['roles:read']))->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        }
        $this->actingAs($developer, 'web')->get('/system/access/roles')->assertOk()->assertInertia(fn (Assert $page) => $page->has('table.data', 3)->where('summary.roles', 3));
        $this->api('/roles', $this->token($developer, ['roles:read']))->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_profile_effective_preview_and_assignment_do_not_reveal_reserved_membership(): void
    {
        $admin = $this->admin();
        $developer = $this->system();
        $this->actingAs($admin, 'web')->get('/account/profile')->assertOk()->assertInertia(fn (Assert $page) => $page->has('profile.roles', 0));
        $preview = app(EffectivePermissions::class)->for($admin, $developer);
        $this->assertSame([], $preview['roles']);
        $this->assertStringNotContainsString('super-system', json_encode($preview));
        $this->assertStringNotContainsString('super-admin', json_encode(app(EffectivePermissions::class)->for($admin, $admin)));
        $assignment = app(AccessData::class)->assignment($admin, $admin);
        $this->assertSame([], $assignment['role_ids']);
        $this->assertSame([], $assignment['options']);
        $this->actingAs($developer, 'web')->get('/account/profile')->assertInertia(fn (Assert $page) => $page->where('profile.roles.0', 'super-system'));
    }

    public function test_replace_preserves_hidden_roles_and_crafted_reserved_ids_are_rejected(): void
    {
        $admin = $this->admin();
        $reader = Role::create(['name' => 'Tambahan biasa', 'guard_name' => 'web']);
        $target = User::factory()->create();
        $target->assignRole('super-admin');
        $target->assignRole($reader);
        $version = fn () => app(AccessData::class)->assignmentVersion($target->fresh());
        $this->actingAs($admin, 'web')->patch('/system/users/'.$target->id.'/roles', ['mode' => 'replace', 'role_ids' => [], 'version' => $version()])->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->hasRole('super-admin'));
        $this->assertFalse($target->fresh()->hasRole($reader));
        foreach (['super-admin', 'super-system'] as $name) {
            $reserved = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            foreach (['add', 'remove', 'replace'] as $mode) {
                $this->patch('/system/users/'.$target->id.'/roles', ['mode' => $mode, 'role_ids' => [$reserved->id], 'version' => $version()])->assertSessionHasErrors('role_ids');
            }
        }
    }

    public function test_admin_cannot_modify_developer_or_other_reserved_account(): void
    {
        $admin = $this->admin();
        $developer = $this->system();
        $otherAdmin = $this->admin();
        foreach ([$developer, $otherAdmin] as $target) {
            $this->assertFalse(Gate::forUser($admin)->allows('update', $target));
            $this->assertFalse(Gate::forUser($admin)->allows('delete', $target));
            $this->actingAs($admin, 'web')->patch('/system/users/'.$target->id, ['name' => 'Diambil alih', 'email' => 'takeover@example.test', 'version' => app(UserData::class)->version($target)])->assertForbidden();
        }
        $this->assertFalse(Gate::forUser($admin)->allows('access.assignRoles', $developer));
        $this->assertTrue(Gate::forUser($admin)->allows('updateProfile', $admin));
        $this->assertFalse(app(ImpersonationPolicy::class)->eligible($admin, $developer));
        $this->assertFalse(app(ImpersonationPolicy::class)->eligible($developer, $otherAdmin));
    }

    public function test_developer_can_assign_reserved_roles_but_last_developer_remains_protected(): void
    {
        $developer = $this->system();
        $this->seed(DatabaseSeeder::class);
        $target = User::factory()->create();
        $assign = function (User $user, array $ids) use ($developer) {
            return $this->actingAs($developer->fresh(), 'web')->patch('/system/users/'.$user->id.'/roles', ['mode' => 'replace', 'role_ids' => $ids, 'version' => app(AccessData::class)->assignmentVersion($user->fresh())]);
        };
        $assign($target, [Role::where('name', 'super-admin')->value('id')])->assertSessionHasNoErrors();
        $assign($developer, [])->assertSessionHasErrors('role_ids');
        $assign($target, [Role::where('name', 'super-system')->value('id')])->assertSessionHasErrors('role_ids'); // Admin aplikasi terakhir juga tetap.
        $target->assignRole('super-system');
        $assign($developer, [])->assertSessionHasNoErrors();
        $this->assertFalse($developer->fresh()->hasRole('super-system'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'roles.assigned', 'actor_id' => $developer->id]);
    }

    public function test_developer_bearer_still_requires_capability_and_active_module(): void
    {
        $developer = $this->system();
        $this->api('/roles', $this->token($developer, ['profile:read']))->assertForbidden();
        $token = $this->token($developer, ['roles:read']);
        $this->api('/roles', $token)->assertOk();
        $this->disableModule('system.access-control');
        $this->api('/roles', $token)->assertForbidden();
    }

    public function test_console_assignment_is_explicit_additive_idempotent_and_audited(): void
    {
        $target = User::factory()->create();
        $hash = $target->password;
        $role = Role::create(['name' => 'Tetap ada', 'guard_name' => 'web']);
        $target->assignRole($role);
        $this->artisan('nusacore:super-system', ['email' => $target->email, '--confirm' => true])->assertSuccessful();
        $this->assertTrue($target->fresh()->hasRole('super-system'));
        $this->assertTrue($target->fresh()->hasRole($role));
        $this->assertSame($hash, $target->fresh()->password);
        $count = DB::table('audit_logs')->where('event', 'roles.assigned')->count();
        $this->artisan('nusacore:super-system', ['email' => $target->email, '--confirm' => true])->assertSuccessful();
        $this->assertSame($count, DB::table('audit_logs')->where('event', 'roles.assigned')->count());
        $this->artisan('nusacore:super-system', ['email' => 'missing@example.test', '--confirm' => true])->assertFailed();
    }

    public function test_partial_responses_and_bearer_user_mutations_enforce_reserved_boundaries(): void
    {
        $admin = $this->admin();
        $developer = $this->system();
        $this->actingAs($admin, 'web')->get('/system/access/roles', [
            'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'System/Access/Roles',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Data' => 'selectedRole,accessPreview,summary',
        ])->assertOk()->assertJsonPath('props.selectedRole', null)->assertJsonCount(0, 'props.accessPreview.options')->assertJsonPath('props.summary.roles', 0);
        $this->api('/users/'.$developer->id, $this->token($admin, ['users:update']), 'PATCH', [
            'email' => 'takeover@example.test', 'version' => app(UserData::class)->version($developer),
        ])->assertForbidden();
        $this->api('/permissions/effective?user='.$developer->id, $this->token($admin, ['permissions:read']))
            ->assertOk()->assertJsonCount(0, 'data.roles')->assertDontSee('super-system')->assertDontSee('super-admin');
        $token = $this->token($developer, ['roles:read']);
        $this->api('/roles', $token)->assertOk();
        $developer->removeRole('super-system');
        $this->api('/roles', $token)->assertForbidden();
    }

    public function test_last_developer_account_cannot_be_disabled_or_deleted(): void
    {
        $developer = $this->system();
        $admin = $this->admin();
        // Akun lain tetap berizin menguji penjagaan terakhir, tanpa peran developer.
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $developer));
        $this->actingAs($developer, 'web')->patch('/system/users/'.$developer->id, [
            'is_active' => false, 'version' => app(UserData::class)->version($developer),
        ])->assertSessionHasErrors('is_active');
        // Jalur domain juga melindungi administrator terakhir saat aktor lain sah.
        $other = $this->system();
        $other->forceFill(['is_active' => false])->save();
        $this->actingAs($developer, 'web')->patch('/system/users/'.$admin->id, [
            'is_active' => false, 'version' => app(UserData::class)->version($admin),
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($developer->fresh()->is_active);
    }

    public function test_console_refuses_unconfirmed_inactive_and_failed_audit_assignments(): void
    {
        $target = User::factory()->create();
        $this->artisan('nusacore:super-system', ['email' => $target->email])->assertFailed();
        $this->assertFalse($target->fresh()->hasRole('super-system'));
        $target->forceFill(['is_active' => false])->save();
        $this->artisan('nusacore:super-system', ['email' => $target->email, '--confirm' => true])->assertFailed();
        $target->forceFill(['is_active' => true])->save();
        $this->mock(RecordAccessAudit::class)
            ->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Audit gagal'));
        $this->artisan('nusacore:super-system', ['email' => $target->email, '--confirm' => true])->assertFailed();
        $this->assertFalse($target->fresh()->hasRole('super-system'));
        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $target->id)->count());
    }

    public function test_existing_application_admin_is_not_promoted_by_repeated_setup(): void
    {
        $admin = $this->admin();
        $hash = $admin->password;
        $create = app(CreateFirstAdministrator::class);
        $this->assertTrue($create->exists());
        $this->assertNull($create(['name' => 'Tidak dibuat', 'email' => 'new@example.test', 'password' => 'Panjang!123Aman']));
        $this->assertFalse($admin->fresh()->hasRole('super-system'));
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame(1, User::count());
    }
}
