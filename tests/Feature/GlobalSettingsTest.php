<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Application\Actions\UpdateUiPreferences;
use App\Core\ApplicationShell\Application\Queries\ShellState;
use App\Core\ApplicationShell\Application\Queries\UiAuthorization;
use App\Core\ApplicationShell\Infrastructure\UserPreference;
use App\Core\Features\FeatureRegistry;
use App\Core\Features\ModuleAvailability;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\GlobalSettings\Application\Actions\RecordSettingsAudit;
use App\Modules\System\GlobalSettings\Application\Actions\UpdateSettings;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\GlobalSettings\Database\Seeders\GlobalSettingsDemoSeeder;
use App\Modules\System\GlobalSettings\Database\Seeders\GlobalSettingsPermissionSeeder;
use App\Modules\System\GlobalSettings\Domain\SettingsRegistry;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GlobalSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GlobalSettingsPermissionSeeder::class);
    }

    private function actor(): User
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo(Permission::where('guard_name', 'web')->get());

        return $actor;
    }

    private function payload(string $group, array $values): array
    {
        return ['group' => $group, 'version' => app(SettingsValues::class)->version(), 'values' => $values];
    }

    private function change(User $actor, string $group, array $values): void
    {
        app(UpdateSettings::class)->execute($actor, $this->payload($group, $values));
    }

    public function test_settings_workspace_requires_permission(): void
    {
        $actor = User::factory()->create();
        $this->get('/system/settings')->assertRedirect('/login');
        $this->actingAs($actor, 'web')->get('/system/settings')->assertForbidden();
        $this->put('/system/settings', [])->assertForbidden();
        $actor->givePermissionTo('system.settings.view');
        $this->get('/system/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->component('System/Settings/Index')
            ->where('settings.canUpdate', false)->where('settings.canUpdateFeatures', false)->where('settings.summary.groups', 5)
            ->where('settings.values', fn ($values) => $values['ui.table.search_min_chars'] === 3)->missing('auth.user.password'));
        $this->put('/system/settings', $this->payload('appearance', ['ui.accent' => 'forest']))->assertForbidden();
        $actor->givePermissionTo('system.settings.update');
        $this->put('/system/settings', $this->payload('features', ['features.users.export' => false]))->assertForbidden();
        $actor->revokePermissionTo('system.settings.update');
        $actor->givePermissionTo('system.features.update');
        $this->put('/system/settings', $this->payload('features', ['features.users.export' => false]))->assertSessionHasNoErrors()->assertRedirect('/system/settings');
        $this->assertFalse(app(FeatureRegistry::class)->enabled('users.export'));
    }

    public function test_typed_updates_are_atomic_audited_and_effective_on_the_next_read(): void
    {
        $actor = $this->actor();
        $this->assertSame(3, app(SettingsValues::class)->get('ui.table.search_min_chars'));
        $this->actingAs($actor)->put('/system/settings', $this->payload('tables', [
            'ui.table.search_min_chars' => 4, 'ui.table.search_debounce_ms' => 500,
            'ui.table.page_size_default' => 25, 'ui.table.page_size_options' => [25, 50], 'ui.table.show_total_records' => false,
        ]))->assertSessionHasNoErrors()->assertStatus(303)->assertRedirect('/system/settings');
        $this->assertSame(4, app(SettingsValues::class)->get('ui.table.search_min_chars'));
        $row = GlobalSetting::where('key', 'ui.table.search_min_chars')->firstOrFail();
        $this->assertTrue(Str::isUlid($row->id));
        $this->assertSame($actor->id, $row->updated_by);
        $this->assertSame(4, $row->value);
        $this->assertDatabaseHas('audit_logs', ['event' => 'settings.updated', 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'source' => 'web']);
        $this->get('/system/users')->assertInertia(fn (Assert $page) => $page->where('table.settings.search_min_chars', 4)->where('table.settings.page_size_default', 25));
        $count = DB::table('audit_logs')->count();
        $this->change($actor, 'tables', ['ui.table.search_min_chars' => 4]);
        $this->assertSame($count, DB::table('audit_logs')->count());
        $this->get('/account/notifications')->assertInertia(fn (Assert $page) => $page->where('table.settings.search_min_chars', 4)->where('table.settings.show_total_records', false));
    }

    public function test_unknown_fields_strict_types_limits_and_inconsistent_page_options_are_rejected(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor);
        foreach ([
            ['tables', ['ui.table.search_min_chars' => '4']], ['tables', ['ui.table.search_min_chars' => true]],
            ['tables', ['ui.table.search_min_chars' => 0]], ['tables', ['ui.table.search_min_chars' => 11]],
            ['tables', ['ui.table.search_debounce_ms' => 99]], ['tables', ['ui.table.search_debounce_ms' => 2001]],
            ['tables', ['ui.table.page_size_options' => []]], ['tables', ['ui.table.page_size_options' => [25, 10]]],
            ['tables', ['ui.table.page_size_options' => [10, 10]]], ['tables', ['ui.table.page_size_options' => [10, '25']]],
            ['tables', ['ui.table.page_size_default' => 20]], ['tables', ['ui.table.show_total_records' => 0]],
            ['security', ['security.impersonation.max_minutes' => 16]], ['appearance', ['ui.accent' => 'unknown']],
            ['appearance', ['app.secret' => 'secret']], ['appearance', ['ui.table.search_min_chars' => 4]],
            ['features', ['features.security.authorization' => false]], ['features', ['features.unknown' => false]],
        ] as [$group, $values]) {
            $this->put('/system/settings', $this->payload($group, $values))->assertSessionHasErrors();
            $this->assertSame(0, GlobalSetting::count());
        }
        $this->put('/system/settings', [...$this->payload('appearance', ['ui.accent' => 'forest']), 'is_public' => true])->assertSessionHasErrors('group');
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'settings.updated')->count());
    }

    public function test_stale_version_and_audit_failure_do_not_apply_changes(): void
    {
        $actor = $this->actor();
        $stale = $this->payload('appearance', ['ui.accent' => 'ruby']);
        $this->change($actor, 'appearance', ['ui.accent' => 'forest']);
        $this->actingAs($actor)->put('/system/settings', $stale)->assertSessionHasErrors('version');
        $this->assertSame('forest', app(SettingsValues::class)->get('ui.accent'));
        $this->mock(RecordSettingsAudit::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Gagal audit uji'));
        try {
            $this->change($actor, 'appearance', ['ui.accent' => 'plum']);
            $this->fail('Audit gagal seharusnya membatalkan mutasi.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gagal audit uji', $exception->getMessage());
        }
        $this->assertSame('forest', app(SettingsValues::class)->get('ui.accent'));
        $this->assertDatabaseHas('global_settings', ['key' => 'ui.accent', 'value' => json_encode('forest')]);
    }

    public function test_personal_preferences_override_global_defaults_without_affecting_other_users(): void
    {
        $actor = $this->actor();
        $other = User::factory()->create();
        $this->change($actor, 'appearance', ['ui.theme' => 'dark', 'ui.accent' => 'forest']);
        $this->change($actor, 'tables', ['ui.table.search_min_chars' => 4]);
        $this->assertSame('forest', app(ShellState::class)->for($other)['preferences']['accent']);
        app(UpdateUiPreferences::class)->execute($other, ['sidebar_collapsed' => true]);
        $this->assertSame('forest', UserPreference::where('user_id', $other->id)->value('accent'));
        app(UpdateUiPreferences::class)->execute($other, ['accent' => 'ruby']);
        $preference = UserPreference::where('user_id', $other->id)->firstOrFail();
        $preference->forceFill(['preferences' => ['tables' => [TableRegistry::USERS => ['search_min_chars' => 2]]]])->save();
        $this->assertSame(2, app(TableSettings::class)->for($other, TableRegistry::USERS)['search_min_chars']);
        $this->assertSame(4, app(TableSettings::class)->for($actor, TableRegistry::USERS)['search_min_chars']);
        $this->assertSame('ruby', app(ShellState::class)->for($other)['preferences']['accent']);
        $this->assertSame('forest', app(ShellState::class)->for($actor)['preferences']['accent']);
    }

    public function test_feature_disabled_denies_direct_export_download_and_queued_work_and_filters_ui_permissions(): void
    {
        $actor = $this->actor();
        $this->assertTrue(Gate::forUser($actor)->allows('export', User::class));
        $this->change($actor, 'features', ['features.users.export' => false, 'features.notifications.export' => false]);
        $this->assertFalse(Gate::forUser($actor)->allows('export', User::class));
        $this->assertNotContains('system.users.export', app(UiAuthorization::class)->for($actor));
        $this->assertNotContains('system.notifications.export', app(UiAuthorization::class)->for($actor));
        $this->actingAs($actor)->get('/system/users')->assertInertia(fn (Assert $page) => $page->where('table.can.export', false));
        $this->post('/account/tables/system.users/exports', ['format' => 'csv'])->assertForbidden();
        $this->post('/account/tables/account.notifications/exports', ['format' => 'csv'])->assertForbidden();
        Storage::fake('local');
        $exports = app(TableExports::class);
        $id = (string) Str::ulid();
        Cache::put($exports->key($actor->id, $id), ['table_id' => TableRegistry::USERS, 'status' => 'queued', 'expires_at' => now()->addHour()->timestamp], 3600);
        $exports->build($actor->id, $id, TableRegistry::USERS, []);
        $this->assertSame('failed', Cache::get($exports->key($actor->id, $id))['status']);
        Storage::disk('local')->assertMissing('table-exports/'.$actor->id.'/'.$id.'.csv');
        $download = URL::temporarySignedRoute('table-exports.download', now()->addMinute(), ['export' => $id]);
        $this->get($download)->assertForbidden();
        $this->change($actor, 'features', ['features.users.export' => true]);
        $noPermission = User::factory()->create();
        $this->assertFalse(Gate::forUser($noPermission)->allows('export', User::class));
        $this->assertTrue(Gate::forUser($actor)->allows('export', User::class));
    }

    public function test_missing_or_disabled_modules_and_immutable_core_flags_fail_safely(): void
    {
        $actor = $this->actor();
        $manifests = app(ModuleAvailability::class)->manifests();
        unset($manifests['system.access-control']);
        $this->partialMock(ModuleAvailability::class)->shouldReceive('manifests')->andReturn($manifests);
        $this->assertFalse(app(FeatureRegistry::class)->enabled('users.export'));
        $this->assertFalse(Gate::forUser($actor)->allows('export', User::class));
        $this->actingAs($actor)->get('/system/settings')->assertForbidden();
        $this->assertFalse(app(FeatureRegistry::class)->enabled('unknown'));
        $this->app->forgetInstance(ModuleAvailability::class);
        $manifests['system.access-control'] = ['enabled' => false, 'dependencies' => [], 'features' => []];
        $this->partialMock(ModuleAvailability::class)->shouldReceive('manifests')->andReturn($manifests);
        $this->assertFalse(app(FeatureRegistry::class)->enabled('users.export'));
        $this->app->forgetInstance(ModuleAvailability::class);
        GlobalSetting::create(['key' => 'features.security.authorization', 'group' => 'features', 'type' => 'boolean', 'value' => false, 'is_editable' => true, 'is_public' => true]);
        app(SettingsValues::class)->forget();
        $this->assertTrue(app(FeatureRegistry::class)->enabled('security.authorization'));
    }

    public function test_settings_audit_keeps_the_utc_instant_with_a_non_utc_database_session(): void
    {
        DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
        $this->travelTo(Carbon::parse('2026-12-10T12:00:00Z'));
        $actor = $this->actor();
        app(RecordSettingsAudit::class)->execute($actor, ['ui.accent' => 'default'], ['ui.accent' => 'forest']);
        $stored = DB::table('audit_logs')->where('event', 'settings.updated')->value('created_at');
        $this->assertSame(now()->utc()->toIso8601String(), Carbon::parse($stored)->utc()->toIso8601String());
        $this->travelBack();
    }

    public function test_demo_seed_is_additive_idempotent_and_does_not_overwrite_saved_values(): void
    {
        $this->seed(GlobalSettingsDemoSeeder::class);
        $count = GlobalSetting::count();
        $this->assertSame(count(app(SettingsRegistry::class)->definitions()), $count);
        GlobalSetting::where('key', 'ui.accent')->update(['value' => json_encode('plum')]);
        $this->seed(GlobalSettingsDemoSeeder::class);
        $this->assertSame($count, GlobalSetting::count());
        app(SettingsValues::class)->forget();
        $this->assertSame('plum', app(SettingsValues::class)->get('ui.accent'));
        $this->assertSame(0, User::count());
        $this->assertDatabaseHas('permissions', ['name' => 'system.features.update', 'guard_name' => 'web']);
    }
}
