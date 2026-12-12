<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Core\Tables\Database\Seeders\TableDemoSeeder;
use App\Core\Tables\Database\Seeders\TablePermissionSeeder;
use App\Core\Tables\SavedTableView;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TableInfrastructureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_partial_inertia_requests_still_authorize_the_notification_workspace(): void
    {
        $owner = User::factory()->create();
        Gate::before(fn ($user, $ability) => $ability === 'viewAny' ? false : null);
        $this->actingAs($owner)->get('/account/notifications', [
            'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'System/Account/Notifications',
            'X-Inertia-Partial-Data' => 'tableResult',
            'X-Inertia-Version' => (new HandleInertiaRequests)->version(Request::create('/')),
        ])->assertForbidden();
    }

    public function test_dev_worker_consumes_the_database_export_queue_even_when_default_connection_is_sync(): void
    {
        $queue = collect(DevCommands::commands())->firstWhere('name', 'queue');
        $this->assertStringContainsString('queue:listen database', $queue['command']);
        $this->assertStringContainsString('--queue=default,table-exports', $queue['command']);
    }

    public function test_table_validation_messages_use_indonesian_even_without_published_language_files(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->getJson('/account/notifications?search[]=invalid')->assertUnprocessable()->assertJsonPath('errors.search.0', 'Isian pencarian harus berupa teks.');
        $this->postJson('/account/notifications/bulk-read', ['ids' => ['invalid']])->assertUnprocessable()->assertJson(['errors' => ['ids.0' => ['Pengenal notifikasi tidak sah.']]]);
    }

    public function test_short_search_is_rejected_and_own_notifications_are_searched_on_server(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new WorkspaceNotice('Pemeriksaan ruangan', 'Jadwal hari Senin.', 'info'));
        $other->notify(new WorkspaceNotice('Pemeriksaan privat', 'Hanya akun lain.', 'warning'));
        $this->actingAs($owner)->getJson('/account/notifications?search=pe')->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->get('/account/notifications?search=pemeriksaan')->assertInertia(fn (Assert $page) => $page
            ->component('System/Account/Notifications')->where('table.tableId', 'account.notifications')
            ->has('table.data', 1)->where('table.data.0.title', 'Pemeriksaan ruangan')->where('table.meta.total', 1));
    }

    public function test_server_sort_filters_page_sizes_literal_search_and_page_clamping(): void
    {
        $user = User::factory()->create();
        for ($i = 1; $i <= 30; $i++) {
            $user->notify(new WorkspaceNotice('Pemeriksaan '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'Informasi layanan.', $i % 2 ? 'info' : 'warning'));
        }
        $user->notifications()->where('data->category', 'warning')->update(['read_at' => now()]);
        $this->actingAs($user)->get('/account/notifications?per_page=25&page=2&sort=title&direction=asc')->assertInertia(fn (Assert $p) => $p
            ->where('table.meta.total', 30)->where('table.meta.current_page', 2)->has('table.data', 5)->where('table.data.0.title', 'Pemeriksaan 26'));
        $this->get('/account/notifications?filters[status]=unread&filters[category]=info&page=99')->assertInertia(fn (Assert $p) => $p
            ->where('table.meta.total', 15)->where('table.meta.current_page', 2)->has('table.data', 5));
        $user->notify(new WorkspaceNotice('Target 50%_ khusus', 'Pola harus literal.'));
        $this->get('/account/notifications?search=50%25_')->assertInertia(fn (Assert $p) => $p->where('table.meta.total', 1));
        foreach (['per_page=999', 'sort=password', 'columns[]=password', 'filters[admin]=1', 'search[]=abcdef', 'view[]=bogus'] as $query) {
            $this->getJson('/account/notifications?'.$query)->assertUnprocessable();
        }
    }

    public function test_typed_settings_and_user_overrides_are_isolated_and_invalid_preferences_fall_back(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        UserPreference::create(['user_id' => $owner->id])->forceFill(['preferences' => ['tables' => ['account.notifications' => [
            'search_min_chars' => 2, 'search_debounce_ms' => 100, 'page_size_default' => 25, 'show_total_records' => false,
        ]]]])->save();
        $settings = app(TableSettings::class);
        $this->assertSame(25, $settings->for($owner, 'account.notifications')['page_size_default']);
        $this->assertSame(3, $settings->for($other, 'account.notifications')['search_min_chars']);
        $this->actingAs($owner)->get('/account/notifications?search=ab')->assertInertia(fn (Assert $p) => $p->where('table.settings.show_total_records', false)->where('table.meta.per_page', 25));
        UserPreference::where('user_id', $owner->id)->first()->forceFill(['preferences' => ['tables' => ['account.notifications' => ['page_size_default' => 999]]]])->save();
        $this->assertSame(10, $settings->for($owner, 'account.notifications')['page_size_default']);
        $this->expectException(ValidationException::class);
        $settings->validate([...config('ui.table'), 'page_size_options' => [25, 10]]);
    }

    public function test_saved_views_are_owned_unique_restored_and_have_one_default(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $base = '/account/tables/account.notifications/views';
        $body = ['name' => 'Belum dibaca', 'is_default' => true, 'definition' => ['filters' => ['status' => 'unread'], 'per_page' => 25]];
        $this->actingAs($owner)->post($base, $body)->assertSessionHasNoErrors()->assertRedirect();
        $first = SavedTableView::where('owner_user_id', $owner->id)->sole();
        $this->get('/account/notifications')->assertInertia(fn (Assert $p) => $p->where('table.view_id', $first->id)->where('table.state.filters.status', 'unread')->where('table.state.per_page', 25));
        $this->post($base, [...$body, 'name' => '  Belum dibaca  '])->assertSessionHasErrors('name');
        $this->post($base, [...$body, 'name' => 'Informasi'])->assertSessionHasNoErrors();
        $this->assertSame(1, SavedTableView::where('owner_user_id', $owner->id)->where('is_default', true)->count());
        $this->patch($base.'/'.$first->id, [...$body, 'name' => 'Untuk ditinjau'])->assertSessionHasNoErrors();
        $this->assertTrue($first->refresh()->is_default);
        $first->forceFill(['definition' => [...$first->definition, 'columns' => ['title', 'removed_column'], 'sort' => 'removed_column', 'per_page' => 500]])->save();
        $this->get('/account/notifications?view='.$first->id)->assertInertia(fn (Assert $p) => $p
            ->where('table.state.columns', ['title'])->where('table.state.per_page', 10)->where('table.notice', 'Tampilan disesuaikan karena kolom, izin atau pengaturan telah berubah.'));
        $this->actingAs($other)->get('/account/notifications?view='.$first->id)->assertNotFound();
        $this->patch($base.'/'.$first->id, $body)->assertNotFound();
        $this->delete($base.'/'.$first->id)->assertNotFound();
        $this->actingAs($owner)->delete($base.'/'.$first->id)->assertRedirect();
        $this->assertDatabaseMissing('saved_table_views', ['id' => $first->id]);
        $this->post('/account/tables/unregistered/views', $body)->assertNotFound();
        $this->post($base, [...$body, 'definition' => 'invalid'])->assertSessionHasErrors('definition');
    }

    public function test_saved_column_is_removed_when_its_permission_is_revoked(): void
    {
        $this->seed(TablePermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo('system.notifications.export');
        $definition = new TableDefinition('example', [
            ['key' => 'title', 'label' => 'Judul', 'sortable' => true, 'required' => true],
            ['key' => 'created_at', 'label' => 'Waktu', 'sortable' => true],
            ['key' => 'message', 'label' => 'Rincian berizin', 'sortable' => false, 'permission' => 'system.notifications.export'],
        ], []);
        $state = app(TableState::class);
        $saved = $state->parse(['columns' => ['title', 'message']], $definition, config('ui.table'), $user);
        $user->revokePermissionTo('system.notifications.export');
        $restored = $state->restore($saved, $definition, config('ui.table'), $user->refresh());
        $this->assertTrue($restored['changed']);
        $this->assertSame(['title'], $restored['state']['columns']);
        $user->forceFill(['is_active' => false])->save();
        $this->actingAs($user)->get('/account/notifications')->assertRedirect('/login');
    }

    public function test_bulk_is_bounded_authorized_partial_idempotent_and_audited_per_changed_row(): void
    {
        $this->seed(TablePermissionSeeder::class);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new WorkspaceNotice('Satu', 'Milik sendiri.'));
        $other->notify(new WorkspaceNotice('Privat', 'Milik akun lain.'));
        $ownId = $owner->notifications()->sole()->id;
        $foreignId = $other->notifications()->sole()->id;
        $missingId = (string) Str::ulid();
        $this->actingAs($owner)->post('/account/notifications/bulk-read', ['ids' => [$ownId]])->assertForbidden();
        $owner->givePermissionTo('system.notifications.bulk_read');
        $this->post('/account/notifications/bulk-read', ['ids' => [$ownId, $foreignId, $missingId]])->assertRedirect()->assertSessionHas('tableResult.results', fn ($results) => array_column($results, 'status') === ['success', 'failed', 'failed']);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'notifications.marked_read')->where('subject_id', $ownId)->count());
        $this->assertNull($other->notifications()->sole()->read_at);
        $this->post('/account/notifications/bulk-read', ['ids' => [$ownId]])->assertSessionHas('tableResult.results.0.status', 'unchanged');
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'notifications.marked_read')->count());
        $this->postJson('/account/notifications/bulk-read', ['ids' => array_map(fn () => (string) Str::ulid(), range(1, 101))])->assertUnprocessable();
        $this->postJson('/account/notifications/bulk-read', ['ids' => [$ownId, $ownId]])->assertUnprocessable();
        $owner->revokePermissionTo('system.notifications.bulk_read');
        $this->post('/account/notifications/bulk-read', ['ids' => [$ownId]])->assertForbidden();
    }

    public function test_demo_seeding_is_idempotent_and_preserves_credentials_preferences_and_existing_read_status(): void
    {
        $role = Role::create(['name' => 'pengguna-demo', 'guard_name' => 'web']);
        $user = User::factory()->create(['email' => 'demo@nusacore.test']);
        $user->assignRole($role);
        $passwordHash = $user->password;
        UserPreference::create(['user_id' => $user->id, 'theme' => 'dark', 'accent' => 'forest', 'sidebar_collapsed' => true]);
        $user->notify(new WorkspaceNotice('Lama', 'Tetap dibaca.'));
        $user->notifications()->update(['read_at' => now()]);
        $old = $user->notifications()->sole();
        $this->seed(TableDemoSeeder::class);
        $this->seed(TableDemoSeeder::class);
        $this->assertSame(25, $user->notifications()->count());
        $this->assertSame($passwordHash, $user->refresh()->password);
        $this->assertNotNull($old->refresh()->read_at);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'theme' => 'dark', 'accent' => 'forest', 'sidebar_collapsed' => true]);
        $this->assertTrue($user->can('system.notifications.export'));
        $this->assertTrue($user->can('system.notifications.bulk_read'));
    }

    public function test_single_read_supplies_row_feedback_and_idempotent_result(): void
    {
        $user = User::factory()->create();
        $user->notify(new WorkspaceNotice('Tinjauan', 'Satu pemberitahuan.'));
        $id = $user->notifications()->sole()->id;
        $this->actingAs($user)->patch('/account/notifications/'.$id.'/read')->assertSessionHas('tableResult.results.0.id', $id)->assertSessionHas('tableResult.results.0.status', 'success');
        $this->patch('/account/notifications/'.$id.'/read')->assertSessionHas('tableResult.results.0.status', 'unchanged');
    }

    public function test_saved_view_database_constraints_keep_owner_keys_names_and_single_default_consistent(): void
    {
        $owner = User::factory()->create();
        $values = ['id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'table_id' => 'account.notifications',
            'name' => 'Bawaan', 'visibility' => 'private', 'definition' => '{}', 'is_default' => true];
        DB::table('saved_table_views')->insert($values);
        foreach ([['id' => (string) Str::ulid(), 'name' => 'Bawaan lain'],
            ['id' => (string) Str::ulid(), 'owner_user_id' => (string) Str::ulid()],
            ['id' => (string) Str::ulid(), 'is_default' => false],
            ['id' => (string) Str::ulid(), 'name' => 'Publik', 'visibility' => 'public', 'is_default' => false]] as $invalid) {
            try {
                DB::transaction(fn () => DB::table('saved_table_views')->insert([...$values, ...$invalid]));
                $this->fail('Pelanggaran integritas harus ditolak basis data.');
            } catch (QueryException) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(1, DB::table('saved_table_views')->count());
    }
}
