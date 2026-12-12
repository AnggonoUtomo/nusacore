<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_show_and_edit_are_pages_with_safe_navigation_and_authorization(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($actor, 'web')->get('/system/users/create')->assertForbidden();
        $this->get('/system/users/'.$target->id.'/edit')->assertForbidden();
        foreach (['view', 'create', 'update'] as $ability) {
            $actor->givePermissionTo(Permission::findOrCreate('system.users.'.$ability, 'web'));
        }
        $this->get('/system/users/create?search=contoh&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('System/Users/Form')->where('user', null)->where('links.index', route('users.index', ['search' => 'contoh', 'page' => '2']))->missing('table'));
        $this->get('/system/users/'.$target->id)->assertInertia(fn (Assert $page) => $page->component('System/Users/Show')->where('user.id', $target->id)->missing('table')->missing('user.password'));
        $this->get('/system/users/'.$target->id.'/edit?return_to=https://example.test')->assertInertia(fn (Assert $page) => $page
            ->component('System/Users/Form')->where('user.id', $target->id)->where('links.index', route('users.index'))->missing('user.password'));
        $target->delete();
        $this->get('/system/users/'.$target->id.'/edit')->assertForbidden();
        $this->get('/system/users/'.$target->id)->assertOk();
    }

    public function test_page_submission_redirects_to_detail_and_uses_email_validation_labels(): void
    {
        $actor = User::factory()->create();
        foreach (['view', 'create', 'update'] as $ability) {
            $actor->givePermissionTo(Permission::findOrCreate('system.users.'.$ability, 'web'));
        }
        $response = $this->actingAs($actor, 'web')->post('/system/users?search=Contoh', ['name' => 'Contoh baru', 'email' => 'halaman@example.test', 'password' => 'Halaman!Aman123', 'is_active' => false])->assertSessionHasNoErrors();
        $target = User::where('email', 'halaman@example.test')->firstOrFail();
        $response->assertRedirect(route('users.show', ['user' => $target->id, 'search' => 'Contoh']));
        $this->patch('/system/users/'.$target->id, ['name' => 'Contoh diubah', 'version' => app(UserData::class)->version($target)])
            ->assertRedirect(route('users.show', $target->id))->assertSessionHasNoErrors();
        $this->post('/system/users', ['name' => 'Salah', 'email' => 'bukan-email', 'password' => 'Halaman!Aman123'])->assertSessionHasErrors(['email' => 'Masukkan email yang sah.']);
    }
}
