<?php

namespace Tests\Feature;

use App\Modules\System\AuditLog\Application\Actions\RecordSecurityAudit;
use App\Modules\System\Identity\Application\Actions\IssueToken;
use App\Modules\System\Identity\Database\Seeders\IdentityPermissionSeeder;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class IdentityTokenApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IdentityPermissionSeeder::class);
    }

    private function actor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['system.tokens.view', 'system.tokens.create', 'system.tokens.revoke']);

        return $user;
    }

    private function api(string $method, string $path, ?string $token = null, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, '/api/v1'.$path, $data, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    public function test_api_rejects_anonymous_requests_and_web_cookie_authentication(): void
    {
        $this->api('POST', '/auth/tokens')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $user = $this->actor();
        $this->actingAs($user, 'web')->getJson('/api/v1/me')->assertUnauthorized();
        $this->api('GET', '/users')->assertUnauthorized();
        $this->api('PATCH', '/me')->assertUnauthorized();
    }

    public function test_profile_requires_valid_bearer_and_does_not_expose_private_attributes(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Profil', ['profile:read'], now()->addDays(7));
        $this->api('GET', '/me', $token->plainTextToken)->assertOk()->assertJsonPath('data.id', $user->id)->assertExactJson(['data' => [...$user->only('id', 'name', 'email', 'is_active'), 'version' => app(UserData::class)->version($user)]]);
        $this->api('GET', '/auth/tokens', $token->plainTextToken)->assertForbidden();
    }

    public function test_api_issues_a_subset_token_once_and_revoke_prevents_reuse(): void
    {
        $user = $this->actor();
        $parent = $user->createToken('Pengelola', ['tokens:create', 'tokens:read', 'tokens:revoke', 'profile:read'], now()->addDays(7));
        $response = $this->api('POST', '/auth/tokens', $parent->plainTextToken, ['name' => 'Anak', 'abilities' => ['profile:read'], 'expires_at' => now()->addDay()->toIso8601String()])->assertCreated();
        $child = $response->json('data.token');
        $id = $response->json('data.metadata.id');
        $this->assertIsString($child);
        $this->assertNotSame($child, DB::table('personal_access_tokens')->where('id', $id)->value('token'));
        $this->api('GET', '/auth/tokens', $parent->plainTextToken)->assertOk()->assertJsonStructure(['data', 'meta', 'links'])->assertDontSee($child)->assertDontSee('tokenable_type');
        $this->api('GET', '/me', $child)->assertOk();
        $this->api('DELETE', '/auth/tokens/'.$id, $parent->plainTextToken)->assertNoContent();
        $this->api('GET', '/me', $child)->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['event' => 'token.revoked', 'subject_id' => $id]);
        $this->assertStringNotContainsString($child, DB::table('audit_logs')->get()->toJson());
    }

    public function test_capabilities_and_expiration_cannot_exceed_parent_or_user_permissions(): void
    {
        $user = $this->actor();
        $parent = $user->createToken('Terbatas', ['tokens:create'], now()->addDay());
        $this->api('POST', '/auth/tokens', $parent->plainTextToken, ['name' => 'Lebih luas', 'abilities' => ['profile:read'], 'expires_at' => now()->addHours(2)->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/auth/tokens', $parent->plainTextToken, ['name' => 'Lebih lama', 'abilities' => ['tokens:create'], 'expires_at' => now()->addDays(2)->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/auth/tokens', $parent->plainTextToken, ['name' => 'Semua', 'abilities' => ['*'], 'expires_at' => now()->addHour()->toIso8601String()])->assertUnprocessable();
        $user->revokePermissionTo('system.tokens.create');
        $this->api('POST', '/auth/tokens', $parent->plainTextToken, ['name' => 'Ditolak', 'abilities' => ['tokens:create'], 'expires_at' => now()->addHour()->toIso8601String()])->assertForbidden();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_other_owners_tokens_are_not_visible_or_revocable(): void
    {
        $user = $this->actor();
        $other = $this->actor()->createToken('Privat', ['profile:read'], now()->addDay());
        $manager = $user->createToken('Saya', ['tokens:read', 'tokens:revoke'], now()->addDay());
        $this->api('GET', '/auth/tokens', $manager->plainTextToken)->assertOk()->assertJsonCount(1, 'data')->assertDontSee('Privat');
        $this->api('DELETE', '/auth/tokens/'.$other->accessToken->id, $manager->plainTextToken)->assertNotFound();
        $this->assertNotNull($other->accessToken->fresh());
    }

    public function test_expired_inactive_and_deleted_accounts_are_rejected_immediately(): void
    {
        $user = $this->actor();
        $expired = $user->createToken('Lama', ['profile:read'], now()->subMinute());
        $valid = $user->createToken('Sah', ['profile:read'], now()->addDay());
        $this->api('GET', '/me', $expired->plainTextToken)->assertUnauthorized();
        $user->forceFill(['is_active' => false])->save();
        $this->api('GET', '/me', $valid->plainTextToken)->assertUnauthorized();
        $user->forceFill(['is_active' => true])->save();
        $user->delete();
        $this->api('GET', '/me', $valid->plainTextToken)->assertUnauthorized();
    }

    public function test_token_validation_and_pagination_are_bounded_and_indonesian(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Kelola', ['tokens:read', 'tokens:create'], now()->addDays(30));
        $this->api('GET', '/auth/tokens?per_page=1000', $token->plainTextToken)->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonPath('errors.per_page.0', 'Parameter halaman tidak sah.');
        $this->api('POST', '/auth/tokens', $token->plainTextToken, ['name' => 'Tidak sah', 'abilities' => ['tokens:read'], 'expires_at' => now()->addDays(31)->toIso8601String()])->assertUnprocessable();
        $this->api('POST', '/auth/tokens', $token->plainTextToken, ['name' => 'Duplikat', 'abilities' => ['tokens:read', 'tokens:read'], 'expires_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
    }

    public function test_revoking_current_token_requires_current_permission_and_applies_immediately(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Kelola', ['tokens:revoke', 'profile:read'], now()->addDay());
        $user->revokePermissionTo('system.tokens.revoke');
        $this->api('DELETE', '/auth/tokens/'.$token->accessToken->id, $token->plainTextToken)->assertForbidden();
        $user->givePermissionTo('system.tokens.revoke');
        $this->api('DELETE', '/auth/tokens/'.$token->accessToken->id, $token->plainTextToken)->assertNoContent();
        $this->api('GET', '/me', $token->plainTextToken)->assertUnauthorized();
    }

    public function test_api_rate_limit_keeps_retry_after_and_safe_error_contract(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Batas', ['profile:read'], now()->addDay());
        for ($i = 0; $i < 60; $i++) {
            $this->api('GET', '/me', $token->plainTextToken)->assertOk();
        }
        $this->api('GET', '/me', $token->plainTextToken)->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('code', 'too_many_requests');
    }

    public function test_unexpected_api_errors_never_return_or_log_raw_exception_content(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Kelola', ['tokens:create'], now()->addDay());
        $this->mock(IssueToken::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Rahasia-mentah-tidak-boleh-keluar'));
        Log::shouldReceive('error')->once()->with('Permintaan identitas gagal diproses.', ['exception_type' => \RuntimeException::class]);
        $this->api('POST', '/auth/tokens', $token->plainTextToken)->assertStatus(500)->assertExactJson(['message' => 'Permintaan tidak dapat diproses.', 'code' => 'server_error']);
    }

    public function test_audit_failure_rolls_back_token_creation_and_revocation(): void
    {
        $user = $this->actor();
        $token = $user->createToken('Kelola', ['tokens:create', 'tokens:revoke', 'profile:read'], now()->addDay());
        $this->mock(RecordSecurityAudit::class)->shouldReceive('execute')->twice()->andThrow(new \RuntimeException('Pencatatan sedang tidak tersedia.'));
        Log::shouldReceive('error')->twice()->with('Permintaan identitas gagal diproses.', ['exception_type' => \RuntimeException::class]);
        $this->api('POST', '/auth/tokens', $token->plainTextToken, ['name' => 'Batal', 'abilities' => ['profile:read'], 'expires_at' => now()->addHour()->toIso8601String()])->assertStatus(500);
        $this->assertSame(1, $user->tokens()->count());
        $this->api('DELETE', '/auth/tokens/'.$token->accessToken->id, $token->plainTextToken)->assertStatus(500);
        $this->api('GET', '/me', $token->plainTextToken)->assertOk();
        $this->assertSame(0, DB::table('audit_logs')->where('actor_id', $user->id)->count());
    }
}
