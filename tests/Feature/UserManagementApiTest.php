<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\Identity\Application\Actions\IssueToken;
use App\Modules\System\Identity\Database\Seeders\IdentityPermissionSeeder;
use App\Modules\System\Identity\Domain\TokenCapabilities;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Database\Seeders\UserManagementPermissionSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([IdentityPermissionSeeder::class, UserManagementPermissionSeeder::class]);
    }

    private function actor(): User
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo(['system.users.view', 'system.users.create', 'system.users.update', 'system.tokens.view', 'system.tokens.create', 'system.tokens.revoke']);

        return $actor;
    }

    private function token(User $actor, array $abilities): string
    {
        return $actor->createToken('Uji API pengguna', $abilities, now()->addDays(7))->plainTextToken;
    }

    private function api(string $method, string $path, ?string $token = null, array $input = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, '/api/v1'.$path, $input, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    private function version(User $user): string
    {
        return app(UserData::class)->version($user->fresh());
    }

    public function test_new_routes_require_bearer_capability_and_current_permission(): void
    {
        $actor = $this->actor();
        $this->api('GET', '/users')->assertUnauthorized();
        $this->actingAs($actor, 'web')->getJson('/api/v1/users')->assertUnauthorized();
        $old = $this->token($actor, ['profile:read']);
        $this->api('GET', '/users', $old)->assertForbidden();
        $this->api('POST', '/users', $old)->assertForbidden();
        $this->api('PATCH', '/me', $old)->assertForbidden();
        $this->api('PATCH', '/users/'.$actor->id, $old)->assertForbidden();
        $read = $this->token($actor, ['users:read']);
        $this->api('GET', '/users', $read)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $actor->revokePermissionTo('system.users.view');
        $this->api('GET', '/users', $read)->assertForbidden();
        $this->api('GET', '/users/'.$actor->id, $read)->assertForbidden();
        $actor->forceFill(['is_active' => false])->save();
        $this->api('GET', '/users', $read)->assertUnauthorized();
        $actor->forceFill(['is_active' => true])->save();
        $actor->delete();
        $this->api('GET', '/users', $read)->assertUnauthorized();
    }

    public function test_create_read_update_share_rules_audit_and_private_representation(): void
    {
        $actor = $this->actor();
        $token = $this->token($actor, ['users:read', 'users:create', 'users:update']);
        $input = ['name' => '  Hana API  ', 'email' => ' HANA.API@EXAMPLE.TEST ', 'password' => 'Panjang!2026Aman', 'is_active' => true];
        $created = $this->api('POST', '/users', $token, $input)->assertCreated()->assertJsonPath('data.name', 'Hana API')->assertJsonPath('data.email', 'hana.api@example.test');
        $id = $created->json('data.id');
        $this->assertTrue(Hash::check($input['password'], User::findOrFail($id)->password));
        $this->assertEqualsCanonicalizing(['id', 'name', 'email', 'is_active', 'created_at', 'updated_at', 'deleted_at', 'version'], array_keys($created->json('data')));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $created->json('data.version'));
        $this->assertMatchesRegularExpression('/(?:Z|\+00:00)$/', $created->json('data.created_at'));
        $this->api('GET', '/users/'.$id, $token)->assertOk()->assertJsonPath('data.id', $id)->assertDontSee('password')->assertDontSee('avatar_url');
        $updated = $this->api('PATCH', '/users/'.$id, $token, ['version' => $created->json('data.version'), 'email' => 'hana.baru@example.test'])->assertOk();
        $this->assertNotSame($created->json('data.version'), $updated->json('data.version'));
        $this->api('PATCH', '/users/'.$id, $token, ['version' => $created->json('data.version'), 'name' => 'Tertinggal'])->assertStatus(409)->assertJsonPath('code', 'conflict')->assertJsonStructure(['errors' => ['version']]);
        $this->assertSame('Hana API', User::findOrFail($id)->name);
        $this->assertSame(2, DB::table('audit_logs')->where('module', 'UserManagement')->where('source', 'api')->count());
        $audit = DB::table('audit_logs')->where('module', 'UserManagement')->get();
        $this->assertStringNotContainsString($input['password'], $audit->toJson());
        $this->assertStringNotContainsString($token, $audit->toJson());
        $this->assertSame($actor->id, $audit->first()->effective_actor_id);
        $this->api('POST', '/users', $token, [...$input, 'email' => 'hana.baru@example.test'])->assertUnprocessable()->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_profile_is_owner_only_with_version_and_no_admin_or_image_attributes(): void
    {
        $actor = User::factory()->create(['email_verified_at' => now()]);
        $token = $this->token($actor, ['profile:read', 'profile:write']);
        $read = $this->api('GET', '/me', $token)->assertOk();
        $this->assertEqualsCanonicalizing(['id', 'name', 'email', 'is_active', 'version'], array_keys($read->json('data')));
        $this->api('PATCH', '/me', $token, ['version' => $read->json('data.version'), 'name' => 'Profil API', 'email' => 'profil.api@example.test'])->assertOk()->assertJsonPath('data.name', 'Profil API');
        $this->assertNull($actor->fresh()->email_verified_at);
        $this->api('PATCH', '/me', $token, ['version' => $read->json('data.version'), 'name' => 'Usang'])->assertStatus(409);
        foreach (['is_active', 'roles', 'permissions', 'password', 'avatar', 'remove_avatar', 'id'] as $key) {
            $this->api('PATCH', '/me', $token, ['version' => $this->version($actor), $key => 'terlarang'])->assertUnprocessable()->assertJsonStructure(['errors' => [$key]]);
        }
        $this->api('GET', '/users', $token)->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['event' => 'users.profile_updated', 'source' => 'api', 'subject_id' => $actor->id]);
    }

    public function test_api_rejects_unknown_input_and_keeps_reserved_admin_and_self_protection(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create();
        $protected = User::factory()->create();
        $protected->assignRole(Role::where('name', 'super-admin')->firstOrFail());
        $token = $this->token($actor, ['users:read', 'users:create', 'users:update']);
        foreach (['password', 'roles', 'permissions', 'avatar', 'remove_avatar', '_method'] as $key) {
            $this->api('PATCH', '/users/'.$target->id, $token, ['version' => $this->version($target), $key => 'terlarang'])->assertUnprocessable()->assertJsonStructure(['errors' => [$key]]);
        }
        $this->api('PATCH', '/users/'.$protected->id, $token, ['version' => $this->version($protected), 'is_active' => false])->assertForbidden();
        $this->api('PATCH', '/users/'.$actor->id, $token, ['version' => $this->version($actor), 'is_active' => false])->assertUnprocessable();
        $this->api('POST', '/users', $token, ['name' => 'Akun', 'email' => 'lemah@example.test', 'password' => 'lemah'])->assertUnprocessable();
        $this->api('PATCH', '/users/'.$target->id, $token, ['name' => 'Tanpa versi'])->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => 'Bearer '.$token])->patch('/api/v1/users/'.$target->id, ['version' => $this->version($target)])->assertStatus(415)->assertJsonPath('code', 'unsupported_media_type');
        $this->assertTrue($actor->fresh()->is_active);
        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame(0, DB::table('audit_logs')->where('module', 'UserManagement')->count());
    }

    public function test_api_list_has_independent_limits_literal_search_and_safe_links(): void
    {
        $actor = $this->actor();
        $token = $this->token($actor, ['users:read']);
        User::factory()->create(['name' => 'Literal%API', 'is_active' => false]);
        User::factory()->create(['name' => 'LiteralXAPI', 'is_active' => false]);
        $deleted = User::factory()->create(['name' => 'Arsip API']);
        $deleted->delete();
        $this->api('GET', '/users?search=Literal%25&filters[status]=inactive', $token)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Literal%API')->assertJsonPath('meta.per_page', 10);
        $this->api('GET', '/users?filters[status]=deleted', $token)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $deleted->id);
        User::factory()->count(10)->create();
        $page = $this->api('GET', '/users?per_page=10&sort=name&direction=asc', $token)->assertOk()->assertJsonCount(10, 'data')->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page'], 'links' => ['prev', 'next']]);
        $this->assertStringContainsString('sort=name', $page->json('links.next'));
        $this->api('GET', '/users?page=100000', $token)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.current_page', 100000);
        foreach (['per_page=1000', 'page=0', 'sort=password', 'direction=raw', 'filters[admin]=true', 'filters[status]=unknown', 'search=ab', 'columns[]=password', 'view=abc'] as $query) {
            $this->api('GET', '/users?'.$query, $token)->assertUnprocessable();
        }
        $this->api('GET', '/users/bukan-ulid', $token)->assertNotFound();
        $this->api('GET', '/users/01J00000000000000000000000', $token)->assertNotFound();
        $this->api('GET', '/users/'.$deleted->id, $token)->assertOk();
        $this->api('PATCH', '/users/'.$deleted->id, $this->token($actor, ['users:update']), ['version' => $this->version($deleted), 'name' => 'Tidak'])->assertForbidden();
    }

    public function test_new_token_abilities_are_explicit_bounded_and_cannot_escalate(): void
    {
        $actor = $this->actor();
        $all = array_slice(array_keys(TokenCapabilities::PERMISSIONS), 0, 8);
        $this->assertCount(8, $all);
        $issued = app(IssueToken::class)->execute($actor, ['name' => 'Delapan kemampuan', 'abilities' => $all, 'expires_at' => now()->addDays(3)->toIso8601String()], 'web');
        $this->assertCount(8, $issued->accessToken->abilities);
        $this->api('POST', '/auth/tokens', $issued->plainTextToken, ['name' => 'Turunan', 'abilities' => ['users:read', 'profile:write'], 'expires_at' => now()->addDay()->toIso8601String()])->assertCreated();
        $old = $this->token($actor, ['tokens:create', 'profile:read']);
        $this->api('POST', '/auth/tokens', $old, ['name' => 'Eskalasi', 'abilities' => ['users:read'], 'expires_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
        $this->assertSame(['tokens:create', 'profile:read'], $actor->tokens()->orderByDesc('id')->first()->abilities);
        $this->api('POST', '/auth/tokens', $issued->plainTextToken, ['name' => 'Lebih lama', 'abilities' => ['users:read'], 'expires_at' => now()->addDays(4)->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/auth/tokens', $issued->plainTextToken, ['name' => 'Sembilan', 'abilities' => [...$all, '*'], 'expires_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/auth/tokens', $issued->plainTextToken, ['name' => 'Objek bukan larik', 'abilities' => ['kemampuan' => 'users:read'], 'expires_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
        $actor->revokePermissionTo('system.users.create');
        $this->api('POST', '/auth/tokens', $issued->plainTextToken, ['name' => 'Izin dicabut', 'abilities' => ['users:create'], 'expires_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/users', $issued->plainTextToken)->assertForbidden();
        $this->assertContains('profile:write', TokenCapabilities::allowedFor(User::factory()->create()));
    }

    public function test_new_ability_options_are_available_on_web_token_form(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor)->get('/account/tokens')->assertOk()->assertInertia(fn ($page) => $page->component('System/Account/Tokens')->has('availableAbilities', 8));

    }
}
