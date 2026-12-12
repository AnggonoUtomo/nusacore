<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Tests\Support\SystemApiTestCase;

class AccessReadApiTest extends SystemApiTestCase
{
    public function test_roles_and_permissions_require_bearer_ability_and_current_permission(): void
    {
        $actor = $this->actor(['system.roles.view', 'system.permissions.view']);
        foreach (['/roles' => 'roles:read', '/permissions' => 'permissions:read', '/permissions/effective' => 'permissions:read'] as $path => $ability) {
            $this->api($path)->assertUnauthorized();
            $this->api($path, $this->token($actor, ['profile:read']))->assertForbidden();
            $this->api($path, $this->token($actor, [$ability]))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        }
        $token = $this->token($actor, ['roles:read', 'permissions:read']);
        $actor->revokePermissionTo(['system.roles.view', 'system.permissions.view']);
        $this->api('/roles', $token)->assertForbidden();
        $this->api('/permissions', $token)->assertForbidden();
        $this->api('/permissions/effective', $token)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($actor->fresh(), 'web')->getJson('/api/v1/roles', ['Authorization' => ''])->assertUnauthorized();
    }

    public function test_role_details_and_lists_are_scoped_paginated_and_do_not_expose_web_actions(): void
    {
        $actor = $this->actor(['system.roles.view', 'system.permissions.view']);
        $token = $this->token($actor, ['roles:read', 'permissions:read']);
        $role = Role::create(['name' => 'Baca % literal', 'guard_name' => 'web']);
        $role->givePermissionTo('system.roles.view');
        Permission::create(['name' => 'legacy.hidden.view', 'guard_name' => 'web']);
        $role->givePermissionTo('legacy.hidden.view');
        $foreign = Role::create(['name' => 'Guard lain', 'guard_name' => 'api']);
        $list = $this->api('/roles?search='.urlencode('% literal').'&per_page=10', $token)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->assertEqualsCanonicalizing(['id', 'name', 'guard_name', 'created_at', 'permissions_count'], array_keys($list->json('data.0')));
        $this->api('/roles/'.$role->id, $token)->assertOk()->assertJsonCount(1, 'data.permissions')->assertDontSee('legacy.hidden')->assertDontSee('users_count')->assertDontSee('version');
        $this->api('/roles/'.$foreign->id, $token)->assertNotFound();
        $this->api('/roles/cacat', $token)->assertNotFound();
        $this->api('/roles?page=999', $token)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.current_page', 999);
        $this->api('/permissions', $token)->assertOk()->assertDontSee('legacy.hidden');
        foreach (['per_page=1000', 'page=0', 'sort=password', 'search=ab', 'filters[x]=a', 'columns[]=name'] as $query) {
            $this->api('/roles?'.$query, $token)->assertUnprocessable();
        }
        $this->api('/roles', $token, 'POST', ['name' => 'Tidak boleh'])->assertStatus(405);
    }

    public function test_effective_permissions_use_shared_preview_and_reject_unapproved_target_access(): void
    {
        $actor = $this->actor(['system.permissions.view']);
        $target = User::factory()->create();
        $target->givePermissionTo('system.roles.view');
        $token = $this->token($actor, ['permissions:read']);
        $this->api('/permissions/effective', $token)->assertOk()->assertJsonPath('data.user.id', $actor->id);
        $this->api('/permissions/effective?user='.$target->id, $token)->assertForbidden();
        $actor->givePermissionTo('system.users.view');
        $this->api('/permissions/effective?user='.$target->id, $token)->assertOk()->assertJsonPath('data.user.id', $target->id)->assertJsonPath('data.permissions.0.name', 'system.roles.view')->assertDontSee($target->email);
        $target->forceFill(['is_active' => false])->save();
        $this->api('/permissions/effective?user='.$target->id, $token)->assertOk()->assertJsonPath('data.active', false)->assertJsonCount(0, 'data.permissions');
        $this->api('/permissions/effective?user=salah', $token)->assertUnprocessable();
        $this->api('/permissions/effective?module=tidak-ada', $token)->assertUnprocessable();
    }

    public function test_access_api_is_closed_when_module_is_disabled(): void
    {
        $actor = $this->actor(['system.roles.view']);
        $token = $this->token($actor,['roles:read']);
        $this->disableModule('system.access-control');
        $this->api('/roles',$token)->assertForbidden();
    }
}
