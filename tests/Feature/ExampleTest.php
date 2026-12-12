<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_initial_page_uses_a_named_route_and_indonesian_content(): void
    {
        $this->assertTrue(Route::has('home'));

        $this->get(route('home', absolute: false))
            ->assertOk()
            ->assertSee('lang="id"', escape: false)
            ->assertInertia(fn (Assert $page) => $page->component('System/Welcome')->where('appName', 'NusaCore')->has('ziggy.routes.home'));
    }

    public function test_only_approved_identity_api_routes_are_exposed(): void
    {
        $routes = collect(Route::getRoutes());

        $api = $routes->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())->values()->all();
        $this->assertSame(['GET|HEAD api/v1/me', 'GET|HEAD api/v1/auth/tokens', 'POST api/v1/auth/tokens', 'DELETE api/v1/auth/tokens/{token}'], $api);
        $this->get('/register')->assertNotFound();
    }
}
