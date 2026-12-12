<?php

namespace Tests\Support;

use App\Core\Modules\ModuleCatalog;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class SystemApiTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_keys(app(PermissionRegistry::class)->definitions()) as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    protected function actor(array $permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    protected function token(User $actor, array $abilities): string
    {
        return $actor->createToken('Uji API baca sistem', $abilities, now()->addDay())->plainTextToken;
    }

    protected function api(string $path, ?string $token = null, string $method = 'GET', array $input = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, '/api/v1'.$path, $input, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    protected function disableModule(string $key): void
    {
        $items = app(ModuleCatalog::class)->all();
        $items[$key]['enabled'] = false;
        $this->partialMock(ModuleCatalog::class)->shouldReceive('all')->andReturn($items);
    }
}
