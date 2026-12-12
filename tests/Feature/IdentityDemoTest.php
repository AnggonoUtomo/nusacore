<?php

namespace Tests\Feature;

use App\Modules\System\Identity\Database\Seeders\IdentityDemoSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Tests\TestCase;

class IdentityDemoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_seed_is_idempotent_does_not_reset_password_and_has_no_administration_access(): void
    {
        config(['identity.demo_password' => 'Uji-acak123!aman']);
        $this->seed(IdentityDemoSeeder::class);
        $demo = User::where('email', 'demo@nusacore.test')->firstOrFail();
        $hash = $demo->password;
        config(['identity.demo_password' => 'Kata-lain456!aman']);
        $this->seed(IdentityDemoSeeder::class);
        $this->assertSame($hash, $demo->fresh()->password);
        $this->assertSame(1, User::where('email', 'demo@nusacore.test')->count());
        $this->assertTrue($demo->can('system.tokens.create'));
        $this->assertFalse($demo->hasRole('super-admin'));
        $this->assertFalse($demo->can('system.users.create'));
    }

    public function test_existing_account_cannot_be_promoted_by_demo_seed(): void
    {
        User::factory()->create(['email' => 'demo@nusacore.test']);
        config(['identity.demo_password' => 'Uji-acak123!aman']);
        $this->expectException(LogicException::class);
        $this->seed(IdentityDemoSeeder::class);
    }

    public function test_demo_seed_refuses_production_before_any_mutation(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(LogicException::class);
        app(IdentityDemoSeeder::class)->run();
    }
}
