<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\Identity\Application\Actions\IssueToken;
use App\Modules\System\Identity\Domain\TokenCapabilities;
use Illuminate\Support\Facades\Route;
use Tests\Support\SystemApiTestCase;

class SystemApiContractTest extends SystemApiTestCase
{
    public function test_all_twenty_runtime_operations_match_documented_capabilities_and_ids(): void
    {
        $yaml = file_get_contents(base_path('docsNusacore/blueprint/api/openapi.yaml'));
        preg_match_all('/^  (\/[^\n]+):\R(.*?)(?=^  \/|\z)/ms', $yaml, $paths, PREG_SET_ORDER);
        $declared = [];
        $ids = [];
        foreach ($paths as $path) {
            preg_match_all('/^    (get|post|patch|delete):\R(.*?)(?=^    (?:get|post|patch|delete):|\z)/ms', $path[2], $operations, PREG_SET_ORDER);
            foreach ($operations as $operation) {
                preg_match('/operationId: ([^\r\n]+)/', $operation[2], $id);
                preg_match('/x-token-ability: ([^\r\n]+)/', $operation[2], $ability);
                $this->assertNotEmpty($ability, 'Seluruh operasi harus mendokumentasikan kemampuan token.');
                $declared[strtoupper($operation[1]).' api/v1'.$path[1]] = $ability[1];
                $ids[] = $id[1];
            }
        }
        $this->assertCount(20, $declared);
        $this->assertCount(20, array_unique($ids));
        $runtime = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/'));
        $this->assertCount(20, $runtime);
        foreach ($runtime as $route) {
            $key = $route->methods()[0].' '.$route->uri();
            $this->assertArrayHasKey($key, $declared);
            $this->assertContains('token.ability:'.$declared[$key], $route->middleware());
            $this->assertContains('auth:sanctum', $route->middleware());
            $this->assertContains('throttle:identity-api', $route->middleware());
        }
    }

    public function test_fifteen_abilities_are_explicit_permission_checked_and_parent_bounded(): void
    {
        $actor = $this->actor(array_keys(app(PermissionRegistry::class)->definitions()));
        $all = array_keys(TokenCapabilities::PERMISSIONS);
        $this->assertCount(15, $all);
        $old = $this->token($actor, ['tokens:create', 'profile:read']);
        $this->api('/roles', $old)->assertForbidden();
        $this->api('/auth/tokens', $old, 'POST', ['name' => 'Turunan ditolak', 'abilities' => ['roles:read'], 'expires_at' => now()->addHours(2)->toIso8601String()])->assertUnprocessable();
        $issued = app(IssueToken::class)->execute($actor, ['name' => 'Lima belas kemampuan', 'abilities' => $all, 'expires_at' => now()->addHours(6)->toIso8601String()], 'web');
        $this->assertCount(15, $issued->accessToken->abilities);
        $this->api('/auth/tokens', $issued->plainTextToken, 'POST', ['name' => 'Baca sah', 'abilities' => ['roles:read', 'settings:read'], 'expires_at' => now()->addHours(2)->toIso8601String()])->assertCreated();
        $this->api('/auth/tokens', $issued->plainTextToken, 'POST', ['name' => 'Terlalu lama', 'abilities' => ['health:read'], 'expires_at' => now()->addHours(7)->toIso8601String()])->assertUnprocessable();
        $this->api('/auth/tokens', $issued->plainTextToken, 'POST', ['name' => 'Terlalu banyak', 'abilities' => [...$all, 'profile:read'], 'expires_at' => now()->addHour()->toIso8601String()])->assertUnprocessable()->assertJsonStructure(['errors' => ['abilities']]);
        $actor->revokePermissionTo('system.roles.view');
        $this->api('/roles', $issued->plainTextToken)->assertForbidden();
        $this->api('/auth/tokens', $issued->plainTextToken, 'POST', ['name' => 'Hak dicabut', 'abilities' => ['roles:read'], 'expires_at' => now()->addHour()->toIso8601String()])->assertUnprocessable();
        $this->assertSame(['tokens:create', 'profile:read'], $actor->tokens()->where('name', 'Uji API baca sistem')->first()->abilities);
    }

    public function test_read_api_rejects_expired_revoked_and_inactive_credentials(): void
    {
        $actor = $this->actor(['system.roles.view']);
        $expired = $actor->createToken('Kedaluwarsa', ['roles:read'], now()->subMinute())->plainTextToken;
        $this->api('/roles', $expired)->assertUnauthorized();
        $issued = $actor->createToken('Akan dicabut', ['roles:read'], now()->addDay());
        $issued->accessToken->delete();
        $this->api('/roles', $issued->plainTextToken)->assertUnauthorized();
        $token = $this->token($actor, ['roles:read']);
        $actor->forceFill(['is_active' => false])->save();
        $this->api('/roles', $token)->assertUnauthorized();
        $actor->forceFill(['is_active' => true])->save();
        $actor->delete();
        $this->api('/roles', $token)->assertUnauthorized();
    }

    public function test_web_token_form_offers_all_fifteen_abilities_without_issuing_a_token(): void
    {
        $actor = $this->actor(array_keys(app(PermissionRegistry::class)->definitions()));
        $this->actingAs($actor)->get('/account/tokens')->assertOk()->assertInertia(fn ($page) => $page
            ->component('System/Account/Tokens')->has('availableAbilities', 15)
            ->where('availableAbilities', array_keys(TokenCapabilities::PERMISSIONS)));
        $this->assertSame(0, $actor->tokens()->count());
    }
}
