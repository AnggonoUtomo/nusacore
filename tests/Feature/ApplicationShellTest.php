<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationShellTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preferences_are_persisted_for_the_current_user_and_shared_with_ssr(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/account/preferences', ['theme' => 'dark', 'accent' => 'forest', 'sidebar_collapsed' => true])->assertRedirect();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'theme' => 'dark', 'accent' => 'forest', 'sidebar_collapsed' => true]);
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('ui.preferences.theme', 'dark')->where('ui.preferences.accent', 'forest')->where('ui.preferences.sidebar_collapsed', true));
    }

    public function test_all_eleven_accents_are_allowed_and_partial_updates_do_not_reset_other_preferences(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/account/preferences', ['theme' => 'dark', 'sidebar_collapsed' => true]);
        foreach (['default', 'clean-default', 'grey', 'stone', 'forest', 'ruby', 'quartz', 'aurora', 'cooper', 'safron', 'plum'] as $accent) {
            $this->patch('/account/preferences', ['accent' => $accent])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'accent' => 'plum', 'theme' => 'dark', 'sidebar_collapsed' => true]);
        $this->assertSame(1, DB::table('user_preferences')->where('user_id', $user->id)->count());
    }

    public function test_preferences_reject_invalid_values_and_cannot_change_another_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->patch('/account/preferences', ['accent' => 'unknown', 'theme' => 'system', 'sidebar_collapsed' => 'yes'])->assertSessionHasErrors(['accent', 'theme', 'sidebar_collapsed']);
        $this->patch('/account/preferences', ['user_id' => $other->id, 'accent' => 'ruby', 'preferences' => ['admin' => true]])->assertRedirect();
        $this->assertDatabaseMissing('user_preferences', ['user_id' => $other->id]);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $owner->id, 'accent' => 'ruby']);
        $this->assertSame([], json_decode(DB::table('user_preferences')->where('user_id', $owner->id)->value('preferences'), true));
    }

    public function test_database_notification_channel_uses_unique_ulids_for_each_recipient(): void
    {
        $users = User::factory()->count(2)->create();
        Notification::send($users, new WorkspaceNotice('Selamat datang', 'Lengkapi pemahaman akses akun Anda.'));
        $ids = DB::table('notifications')->pluck('id')->all();
        $this->assertCount(2, $ids);
        $this->assertCount(2, array_unique($ids));
        foreach ($ids as $id) {
            $this->assertTrue(Str::isUlid($id));
        }
        $this->assertSame(1, $users->first()->unreadNotifications()->count());
    }

    public function test_notification_reads_are_scoped_idempotent_and_keep_unread_count_consistent(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new WorkspaceNotice('Milik saya', 'Pemberitahuan untuk pemilik.'));
        $other->notify(new WorkspaceNotice('Milik orang lain', 'Pesan privat.'));
        $own = $owner->notifications()->firstOrFail();
        $foreign = $other->notifications()->firstOrFail();
        $this->actingAs($owner)->get('/account/notifications')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Account/Notifications')->has('table.data', 1)->where('ui.notifications.unread_count', 1));
        $this->patch('/account/notifications/'.$foreign->id.'/read')->assertNotFound();
        $this->patch('/account/notifications/'.$own->id.'/read')->assertRedirect();
        $readAt = $own->fresh()->read_at;
        $this->patch('/account/notifications/'.$own->id.'/read')->assertRedirect();
        $this->assertTrue($readAt->equalTo($own->fresh()->read_at));
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('ui.notifications.unread_count', 0));
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_mark_all_only_updates_owned_unread_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Notification::send([$user, $other], new WorkspaceNotice('Pembaruan', 'Pemberitahuan baru.'));
        $this->actingAs($user)->post('/account/notifications/read-all')->assertRedirect();
        $this->post('/account/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_guests_and_inactive_accounts_cannot_mutate_shell_data(): void
    {
        $this->patch('/account/preferences', ['accent' => 'ruby'])->assertRedirect('/login');
        $this->post('/account/notifications/read-all')->assertRedirect('/login');
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->patch('/account/preferences', ['accent' => 'ruby'])->assertRedirect('/login');
        $this->assertDatabaseMissing('user_preferences', ['user_id' => $user->id]);
    }

    public function test_profile_and_navigation_only_expose_authorized_account_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account/profile')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Account/Profile')->where('auth.user.id', $user->id)->missing('auth.user.password')->missing('auth.user.avatar_path')->where('ui.navigation.0.route', 'dashboard'));
        $this->patch('/account/profile', ['name' => 'Tidak diizinkan'])->assertRedirect()->assertSessionHasErrors('version');
        $this->assertNotSame('Tidak diizinkan', $user->fresh()->name);
    }

    public function test_preference_partial_reload_keeps_shell_data_without_reloading_page_payload(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withHeaders([
            'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'System/Account/Profile', 'X-Inertia-Partial-Data' => 'ui',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
        ])->get('/account/profile')->assertOk()
            ->assertJsonStructure(['props' => ['ui' => ['preferences', 'accents', 'navigation', 'notifications']]])
            ->assertJsonMissingPath('props.profile')->assertJsonPath('props.auth.user.id', $user->id)
            ->assertJsonPath('props.auth.permissions', [])->assertJsonMissingPath('props.ziggy');
    }

    public function test_notification_output_is_bounded_and_filters_private_or_executable_fields(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 12; $i++) {
            $user->notify(new WorkspaceNotice('Pemberitahuan '.$i, 'Pesan akun.'));
        }
        $user->notifications()->latest()->first()->forceFill(['data' => ['title' => '<script>Judul</script>', 'message' => 'Pesan', 'url' => 'javascript:alert(1)', 'private' => 'Nilai privat']])->save();
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('ui.notifications.recent', 5)->where('ui.notifications.unread_count', 12)->missing('ui.notifications.recent.0.url')->missing('ui.notifications.recent.0.private'));
        $this->get('/account/notifications')->assertInertia(fn (Assert $page) => $page->has('table.data', 10)->where('table.meta.total', 12));
        $this->get('/account/notifications?page=2')->assertInertia(fn (Assert $page) => $page->has('table.data', 2));
        $this->get('/account/notifications?page=invalid')->assertSessionHasErrors('page');
    }
}
