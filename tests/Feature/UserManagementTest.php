<?php

namespace Tests\Feature;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\TableExports;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Database\Seeders\UserManagementDemoSeeder;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;
use Tighten\Ziggy\Ziggy;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function actor(): User
    {
        $user = User::factory()->create();
        foreach (['view', 'create', 'update', 'delete', 'restore', 'export', 'bulk_update'] as $ability) {
            $user->givePermissionTo(Permission::findOrCreate('system.users.'.$ability, 'web'));
        }

        return $user;
    }

    private function version(User $user): string
    {
        return app(UserData::class)->version($user->fresh());
    }

    public function test_web_crud_is_permission_guarded_unique_safe_and_audited(): void
    {
        $ordinary = User::factory()->create();
        $this->actingAs($ordinary)->get('/system/users')->assertForbidden();
        $actor = $this->actor();
        $this->actingAs($actor)->post('/system/users', ['name' => '  Hana Utami ', 'email' => ' HANA@EXAMPLE.TEST ', 'password' => 'Aman!2026Panjang', 'is_active' => true])->assertSessionHasNoErrors()->assertRedirect();
        $target = User::where('email', 'hana@example.test')->firstOrFail();
        $this->assertSame('Hana Utami', $target->name);
        $this->assertTrue(Hash::check('Aman!2026Panjang', $target->password));
        $this->assertSame(0, $target->roles()->count());
        $this->post('/system/users', ['name' => 'Tidak sah', 'email' => 'other@example.test', 'password' => 'Aman!2026Panjang', 'roles' => ['super-admin']])->assertSessionHasErrors('roles');
        $version = $this->version($target);
        $this->patch('/system/users/'.$target->id, ['name' => 'Hana Baru', 'email' => $target->email, 'is_active' => true, 'version' => $version])->assertSessionHasNoErrors();
        $this->patch('/system/users/'.$target->id, ['name' => 'Tertinggal', 'version' => $version])->assertSessionHasErrors('version');
        $this->delete('/system/users/'.$target->id, ['confirmation' => true, 'version' => $this->version($target)])->assertSessionHasNoErrors();
        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->post('/system/users', ['name' => 'Duplikat', 'email' => $target->email, 'password' => 'Aman!2026Panjang'])->assertSessionHasErrors('email');
        $this->post('/system/users/'.$target->id.'/restore', ['confirmation' => true, 'version' => $this->version($target)])->assertSessionHasNoErrors();
        $this->assertNull($target->fresh()->deleted_at);
        $this->assertStringNotContainsString('Aman!2026Panjang', json_encode(DB::table('audit_logs')->get()));
        $this->assertSame(4, DB::table('audit_logs')->where('module', 'UserManagement')->count());
    }

    public function test_last_active_super_admin_and_current_account_cannot_be_disabled_or_deleted(): void
    {
        $actor = $this->actor();
        // A10: hanya developer dapat mengelola akun administrator terlindungi.
        $actor->assignRole(Role::firstOrCreate(['name' => 'super-system', 'guard_name' => 'web']));
        $target = User::factory()->create();
        $target->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
        $this->actingAs($actor)->patch('/system/users/'.$target->id, ['is_active' => false, 'version' => $this->version($target)])->assertSessionHasErrors('is_active');
        $this->delete('/system/users/'.$target->id, ['confirmation' => true, 'version' => $this->version($target)])->assertSessionHasErrors('is_active');
        $this->patch('/system/users/'.$actor->id, ['is_active' => false, 'version' => $this->version($actor)])->assertSessionHasErrors('is_active');
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_own_profile_never_accepts_security_fields_or_another_owner(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($actor)->patch('/account/profile', ['name' => 'Nama Baru', 'email' => 'profil@example.test', 'version' => $this->version($actor)])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $actor->fresh()->name);
        $this->patch('/account/profile', ['is_active' => false, 'version' => $this->version($actor)])->assertSessionHasErrors('is_active');
        $this->patch('/system/users/'.$other->id, ['name' => 'Dilarang', 'version' => $this->version($other)])->assertForbidden();
        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_users_table_validates_query_filters_saved_view_owner_and_bulk_partial_result(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create(['name' => 'Target 50%_ literal']);
        $this->actingAs($actor)->get('/system/users?search=50%25_')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('System/Users/Index')->where('table.tableId', 'system.users')->where('table.meta.total', 1)->where('table.data.0.id', $target->id)
            ->missing('table.data.0.password')->missing('table.data.0.roles'));
        foreach (['search=ab', 'sort=password', 'columns[]=password', 'filters[status]=unknown', 'filters[admin]=true'] as $query) {
            $this->getJson('/system/users?'.$query)->assertUnprocessable();
        }
        $this->post('/account/tables/system.users/views', ['name' => 'Pengguna aktif', 'is_default' => true, 'definition' => ['filters' => ['status' => 'active']]])->assertRedirect();
        $view = SavedTableView::where('owner_user_id', $actor->id)->firstOrFail();
        $this->get('/system/users?view='.$view->id)->assertInertia(fn (AssertableInertia $page) => $page->where('table.state.filters.status', 'active'));
        $other = $this->actor();
        $this->actingAs($other)->get('/system/users?view='.$view->id)->assertNotFound();
        $unknown = (string) Str::ulid();
        $this->actingAs($actor)->post('/system/users/bulk-disable', ['ids' => [$actor->id, $target->id, $unknown]])
            ->assertSessionHas('tableResult.results.0.status', 'failed')->assertSessionHas('tableResult.results.1.status', 'success')->assertSessionHas('tableResult.results.2.status', 'failed');
        $this->assertTrue($actor->fresh()->is_active);
        $this->assertFalse($target->fresh()->is_active);
        $actor->revokePermissionTo('system.users.bulk_update');
        $this->post('/system/users/bulk-disable', ['ids' => [$target->id]])->assertForbidden();
    }

    public function test_user_csv_uses_own_permission_and_safe_columns_and_rechecks_download_permission(): void
    {
        Storage::fake('local');
        $actor = $this->actor();
        User::factory()->create(['name' => '=FORMULA khusus']);
        $this->actingAs($actor)->post('/account/tables/system.users/exports', ['format' => 'csv', 'search' => 'FORMULA', 'columns' => ['name', 'email']])->assertRedirect();
        $files = array_values(array_filter(Storage::disk('local')->allFiles('table-exports'), fn ($path) => str_ends_with($path, '.csv')));
        $this->assertCount(1, $files);
        $csv = Storage::disk('local')->get($files[0]);
        $this->assertStringContainsString("'=FORMULA", $csv);
        $this->assertStringNotContainsString('password', $csv);
        $id = basename($files[0], '.csv');
        $status = app(TableExports::class)->status($actor, $id);
        $this->assertSame('ready', $status['status']);
        $context = json_decode(DB::table('audit_logs')->where('event', 'tables.exported')->where('subject_id', $id)->value('context'), true);
        $this->assertSame('system.users', $context['table_id']);
        $this->get($status['download_url'])->assertOk()->assertDownload();
        $actor->revokePermissionTo('system.users.export');
        $this->get($status['download_url'])->assertForbidden();
    }

    public function test_profile_avatar_is_private_owner_bound_and_invalid_upload_rolls_back_identity(): void
    {
        Storage::fake('media_private');
        $actor = User::factory()->create();
        $file = UploadedFile::fake()->image('foto.png', 64, 64);
        $this->actingAs($actor)->post('/account/profile', ['_method' => 'patch', 'avatar' => $file, 'version' => $this->version($actor)])->assertSessionHasNoErrors();
        $media = $actor->media()->firstOrFail();
        $url = route('users.avatar', ['user' => $actor->id, 'media' => $media->id]);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $this->get($url)->headers->get('Cache-Control'));
        $other = User::factory()->create();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->get(route('users.avatar', ['user' => $other->id, 'media' => $media->id]))->assertNotFound();
        $this->actingAs($actor)->post('/account/profile', ['_method' => 'patch', 'name' => 'Tidak tersimpan', 'version' => $this->version($actor), 'avatar' => UploadedFile::fake()->createWithContent('foto.svg', '<svg/>')])->assertSessionHasErrors('avatar');
        $this->assertNotSame('Tidak tersimpan', $actor->fresh()->name);
        $this->assertSame($media->id, $actor->media()->sole()->id);
        $this->patch('/account/profile', ['remove_avatar' => true, 'version' => $this->version($actor)])->assertSessionHasNoErrors();
        $this->get($url)->assertNotFound();
        $this->assertNull(app(UserData::class)->avatarId($actor->fresh()));
    }

    public function test_demo_seeder_is_idempotent_preserves_credentials_and_existing_fixture_changes(): void
    {
        $demo = User::factory()->create(['email' => 'demo@nusacore.test']);
        $demo->assignRole(Role::firstOrCreate(['name' => 'pengguna-demo', 'guard_name' => 'web']));
        $before = $demo->only('password', 'remember_token', 'is_active');
        $this->seed(UserManagementDemoSeeder::class);
        $sample = User::where('email', 'contoh.pengguna.1@nusacore.test')->firstOrFail();
        $this->assertFalse($sample->is_active);
        $sample->update(['name' => 'Nama yang sudah disesuaikan']);
        $this->seed(UserManagementDemoSeeder::class);
        $this->assertSame(13, User::count());
        $this->assertSame($before, $demo->fresh()->only('password', 'remember_token', 'is_active'));
        $this->assertSame('Nama yang sudah disesuaikan', $sample->fresh()->name);
        $this->assertFalse($demo->fresh()->hasRole('super-admin'));
        $this->assertTrue($demo->fresh()->can('system.users.view'));
        $this->assertSame(0, $sample->permissions()->count());
    }

    public function test_ziggy_exposes_every_user_and_profile_form_route_to_ssr(): void
    {
        $routes = (new Ziggy)->toArray()['routes'];
        foreach (['users.index', 'users.show', 'users.store', 'users.update', 'users.destroy', 'users.restore', 'profile.update'] as $name) {
            $this->assertArrayHasKey($name, $routes);
        }
    }

    public function test_invalid_password_bytes_and_oversized_avatar_id_are_validation_errors_not_server_errors(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor);
        foreach (['Aman1!'.str_repeat('é', 34), "Aman!2026\0Panjang"] as $password) {
            $this->postJson('/system/users', ['name' => 'Tidak tersimpan', 'email' => 'password-byte@example.test', 'password' => $password])->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        $this->assertDatabaseMissing('users', ['email' => 'password-byte@example.test']);
        $this->get('/system/users/'.$actor->id.'/avatar/999999999999999999999999999999999')->assertNotFound();
    }

    public function test_admin_deactivation_is_enforced_on_following_web_and_bearer_request(): void
    {
        $actor = $this->actor();
        $target = User::factory()->create();
        $token = $target->createToken('Profil', ['profile:read'], now()->addDay())->plainTextToken;
        $this->actingAs($actor)->patch('/system/users/'.$target->id, ['is_active' => false, 'version' => $this->version($target)])->assertSessionHasNoErrors();
        $this->actingAs($target->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $target->id]);
    }

    public function test_partial_user_response_cannot_bypass_revoked_view_permission(): void
    {
        $actor = $this->actor();
        $actor->revokePermissionTo('system.users.view');
        $this->actingAs($actor)->get('/system/users', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'System/Users/Index',
            'X-Inertia-Partial-Data' => 'tableResult',
        ])->assertForbidden();
    }

    public function test_expired_user_export_does_not_require_unrelated_notification_permission(): void
    {
        Storage::fake('local');
        $actor = $this->actor();
        $exports = app(TableExports::class);
        $id = $exports->start($actor, 'system.users', ['format' => 'csv']);
        $this->travel(61)->minutes();
        $this->assertSame('expired', $exports->status($actor, $id, 'system.users')['status']);
        $this->actingAs($actor)->get('/system/users?export='.$id)->assertInertia(fn (AssertableInertia $page) => $page->where('tableExport.status', 'expired'));
    }
}
