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
            ->assertInertia(fn (Assert $page) => $page->component('Welcome')->where('appName', 'NusaCore')->has('ziggy.routes.home'));
    }

    public function test_the_installation_only_exposes_the_initial_web_route(): void
    {
        $routes = collect(Route::getRoutes());

        $this->assertCount(1, $routes);
        $this->assertSame('/', $routes->first()->uri());
        $this->get('/register')->assertNotFound();
    }
}
