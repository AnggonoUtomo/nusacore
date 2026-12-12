<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Database\Seeders\ShellDemoSeeder;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Modules\System\Identity\Database\Seeders\IdentityDemoSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Tests\TestCase;

class ApplicationShellDemoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_seed_preserves_read_state_preferences_and_account_credentials(): void
    {
        config(['identity.demo_password' => 'Contoh-uji123!aman']);
        $this->seed(IdentityDemoSeeder::class);
        $this->seed(ShellDemoSeeder::class);
        $user = User::where('email', 'demo@nusacore.test')->firstOrFail();
        $password = $user->password;
        $user->notifications()->firstOrFail()->markAsRead();
        UserPreference::where('user_id', $user->id)->update(['accent' => 'plum', 'theme' => 'dark']);
        $this->seed(ShellDemoSeeder::class);
        $this->assertSame(2, $user->notifications()->count());
        $this->assertSame(1, $user->unreadNotifications()->count());
        $this->assertSame($password, $user->fresh()->password);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'accent' => 'plum', 'theme' => 'dark']);
    }

    public function test_shell_demo_seed_refuses_production(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(LogicException::class);
        app(ShellDemoSeeder::class)->run();
    }
}
