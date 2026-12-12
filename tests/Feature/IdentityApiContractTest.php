<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IdentityApiContractTest extends TestCase
{
    public function test_runtime_identity_routes_match_declared_openapi_methods_capabilities_and_operation_ids(): void
    {
        $yaml = file_get_contents(base_path('docsNusacore/blueprint/api/openapi.yaml'));
        preg_match_all('/^  (\/[^\n]+):\R(.*?)(?=^  \/|\z)/ms', $yaml, $paths, PREG_SET_ORDER);
        $declared = [];
        foreach ($paths as $path) {
            preg_match_all('/^    (get|post|patch|delete):\R(.*?)(?=^    (?:get|post|patch|delete):|\z)/ms', $path[2], $operations, PREG_SET_ORDER);
            foreach ($operations as $operation) {
                if (preg_match('/x-implemented-by: TASK-(004|013)/', $operation[2])) {
                    preg_match('/operationId: ([^\r\n]+)/', $operation[2], $id);
                    preg_match('/x-token-ability: ([^\r\n]+)/', $operation[2], $ability);
                    $declared[strtoupper($operation[1]).' api/v1'.$path[1]] = ['id' => $id[1], 'ability' => $ability[1]];
                }
            }
        }
        $this->assertCount(9, $declared);
        $this->assertSame(['listApiTokens', 'createApiToken', 'revokeApiToken', 'getProfile', 'updateProfile', 'listUsers', 'createUser', 'getUser', 'updateUser'], array_column(array_values($declared), 'id'));
        $runtime = collect(Route::getRoutes())->filter(fn ($route) => isset($declared[$route->methods()[0].' '.$route->uri()]));
        $this->assertCount(9, $runtime);
        foreach ($runtime as $route) {
            $key = $route->methods()[0].' '.$route->uri();
            $this->assertArrayHasKey($key, $declared);
            $this->assertContains('token.ability:'.$declared[$key]['ability'], $route->middleware());
            $this->assertContains('auth:sanctum', $route->middleware());
        }
    }
}
