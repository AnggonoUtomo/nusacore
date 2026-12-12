<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class FrameworkSecurityPatchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_relation_two_argument_values_cannot_become_operators(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Pembaca keamanan', 'guard_name' => 'web']);
        $user->assignRole($role);
        foreach (['<>', '!='] as $input) {
            $this->assertFalse(User::whereKey($user->id)->whereRelation('roles', 'name', $input)->exists());
        }
        $this->assertTrue(User::whereKey($user->id)->whereRelation('roles', 'name', 'Pembaca keamanan')->exists());
    }

    public function test_pivot_two_argument_values_cannot_expand_matches(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Pembaca keamanan', 'guard_name' => 'web']);
        $user->assignRole($role);
        foreach (['<>', '!='] as $input) {
            $this->assertFalse($user->roles()->wherePivot('role_id', $input)->exists());
        }
        $this->assertTrue($user->roles()->wherePivot('role_id', $role->id)->exists());
    }

    public function test_where_not_treats_operator_strings_as_literal_values(): void
    {
        $normal = User::factory()->create(['name' => 'Ayu']);
        $literal = User::factory()->create(['name' => '<>']);
        $query = fn () => User::whereIn('id', [$normal->id, $literal->id]);
        $this->assertSame([$normal->id], $query()->whereNot('name', '<>')->pluck('id')->all());
        $this->assertSame([$literal->id], $query()->whereNot('name', 'Ayu')->pluck('id')->all());
    }

    public function test_wildcard_validation_placeholders_are_not_expanded_recursively(): void
    {
        foreach ([':ATTRIBUTE:ATTRIBUTE', ':Attribute:ATTRIBUTE', '0'] as $key) {
            $validator = Validator::make(['items' => [$key => ['name' => null]]], ['items.*.name' => 'required'], ['required' => 'Kolom :attribute wajib.']);
            $this->assertSame('Kolom items.'.$key.'.name wajib.', $validator->errors()->first());
        }
    }

    public function test_trusted_proxy_rejects_non_path_prefixes_and_preserves_path_prefix(): void
    {
        $proxies = Request::getTrustedProxies();
        $headers = Request::getTrustedHeaderSet();
        $middleware = new class extends TrustProxies
        {
            protected $proxies = '*';
        };
        try {
            foreach (['https://luar.example', '//luar.example', 'javascript:alert(1)', '/aplikasi'] as $prefix) {
                $request = Request::create('https://nusacore.test/panel', server: ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PREFIX' => $prefix]);
                $response = $middleware->handle($request, fn ($r) => new Response($r->getBaseUrl()));
                $this->assertSame($prefix === '/aplikasi' ? '/aplikasi' : '', $response->getContent());
            }
        } finally {
            Request::setTrustedProxies($proxies, $headers);
        }
    }

    public function test_trusted_proxy_keeps_vite_asset_tags_safe_and_preserves_path_prefix(): void
    {
        $proxies = Request::getTrustedProxies();
        $headers = Request::getTrustedHeaderSet();
        $middleware = new class extends TrustProxies
        {
            protected $proxies = '*';
        };

        try {
            foreach (['/"><img src=x>', '/aplikasi'] as $prefix) {
                $request = Request::create('https://nusacore.test/panel', server: ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PREFIX' => $prefix]);
                $response = $middleware->handle($request, function ($request) {
                    $urls = new UrlGenerator(new RouteCollection, $request);
                    $vite = (new Vite)->createAssetPathsUsing(fn ($path) => $urls->asset($path));

                    return new Response((string) $vite('resources/js/app.tsx'));
                });
                $html = $response->getContent();
                $this->assertStringNotContainsString('<img', $html);
                $base = $prefix === '/aplikasi' ? '/aplikasi' : '';
                $this->assertStringContainsString('src="https://nusacore.test'.$base.'/build/', $html);
            }
        } finally {
            Request::setTrustedProxies($proxies, $headers);
        }
    }

    public function test_same_origin_redirect_rejects_backslashes_and_preserves_local_target(): void
    {
        foreach (['https://luar.example\\@nusacore.test/tujuan', 'https://nusacore.test/tujuan', 'https://luar.example/tujuan'] as $url) {
            $response = (new RedirectResponse($url))->setRequest(Request::create('https://nusacore.test/asal'))->enforceSameOrigin('/aman');
            $this->assertSame($url === 'https://nusacore.test/tujuan' ? $url : '/aman', $response->getTargetUrl());
        }
    }
}
