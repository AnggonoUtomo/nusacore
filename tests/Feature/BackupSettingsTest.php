<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\GlobalSettings\Database\Seeders\GlobalSettingsPermissionSeeder;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupStore;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackupSettingsTest extends TestCase
{
    use DatabaseTransactions;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GlobalSettingsPermissionSeeder::class);
        $this->directory = storage_path('app/private/backup-test-'.bin2hex(random_bytes(8)));
        config(['backup.root' => $this->directory]);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }

    private function developer(): User
    {
        $actor = User::factory()->create(['password' => 'test-backup-password']);
        $actor->assignRole(Role::firstOrCreate(['name' => AccessRules::SYSTEM, 'guard_name' => 'web']));

        return $actor;
    }

    public function test_admin_cannot_read_archives_or_request_operations(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin)->get('/system/settings')->assertOk()->assertInertia(fn ($page) => $page->where('backups', null));
        $this->post('/system/settings/backups', ['confirmed' => true])->assertForbidden();
        $this->post('/system/settings/backups/restore', [])->assertForbidden();
        $this->post('/system/settings/backups/import', [])->assertForbidden();
        $this->put('/system/settings/backups/schedule', [])->assertForbidden();
        $this->get('/system/settings/backups/'.Str::ulid())->assertForbidden();
        $this->assertDirectoryDoesNotExist($this->directory);
    }

    public function test_manual_backup_requires_confirmation_and_is_audited_and_queued_once(): void
    {
        $actor = $this->developer();
        $this->actingAs($actor)->post('/system/settings/backups', [])->assertSessionHasErrors('confirmed');
        $this->assertSame([], app(BackupStore::class)->records('job'));
        $this->post('/system/settings/backups', ['confirmed' => true])->assertRedirect('/system/settings?section=backup');
        $jobs = app(BackupStore::class)->records('job');
        $this->assertCount(1, $jobs);
        $this->assertSame('queued', $jobs[0]['status']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'backups.manual_requested', 'actor_id' => $actor->id]);
        $this->post('/system/settings/backups', ['confirmed' => true])->assertSessionHasErrors('backup');
        $this->assertCount(1, app(BackupStore::class)->records('job'));
    }

    public function test_restore_requires_password_application_and_confirmation(): void
    {
        $this->actingAs($this->developer())->post('/system/settings/backups/restore', ['archive' => (string) Str::ulid(), 'confirmed' => false, 'password' => 'wrong', 'application' => 'wrong'])
            ->assertSessionHasErrors(['confirmed', 'password', 'application']);
        $this->assertSame([], app(BackupStore::class)->records('job'));
    }

    public function test_daily_schedule_is_persisted_without_database_restoration_state(): void
    {
        $this->actingAs($this->developer())->put('/system/settings/backups/schedule', ['enabled' => true, 'time' => '23:30'])->assertRedirect();
        $this->assertSame(['enabled' => true, 'time' => '23:30', 'last_slot' => null], app(BackupManager::class)->schedule());
        $this->put('/system/settings/backups/schedule', ['enabled' => true, 'time' => '25:99'])->assertSessionHasErrors('time');
        $this->assertSame('23:30', app(BackupManager::class)->schedule()['time']);
    }

    public function test_queued_operation_rechecks_the_requesters_role(): void
    {
        $actor = $this->developer();
        $manager = app(BackupManager::class);
        $id = $manager->enqueue($actor, 'manual');
        $actor->syncRoles([]);
        $manager->tick();
        $this->assertSame('failed', app(BackupStore::class)->read('job-'.$id)['status']);
        $this->assertSame([], app(BackupStore::class)->records('archive'));
    }

    public function test_interrupted_restore_is_never_replayed(): void
    {
        $id = (string) Str::ulid();
        app(BackupStore::class)->write('job-'.$id, ['id' => $id, 'type' => 'restore', 'status' => 'running']);
        app(BackupManager::class)->tick();
        $this->assertSame('failed', app(BackupStore::class)->read('job-'.$id)['status']);
    }
}
