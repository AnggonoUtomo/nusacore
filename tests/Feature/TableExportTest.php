<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Notifications\WorkspaceNotice;
use App\Core\Tables\BuildTableExport;
use App\Core\Tables\Database\Seeders\TablePermissionSeeder;
use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TableExportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(TablePermissionSeeder::class);
    }

    private function actor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system.notifications.export');

        return $user;
    }

    private function notices(User $user, int $count): void
    {
        foreach (array_chunk(range(1, $count), 500) as $chunk) {
            DB::table('notifications')->insert(array_map(fn ($i) => ['id' => (string) Str::ulid(), 'notifiable_id' => $user->id,
                'notifiable_type' => $user->getMorphClass(), 'type' => WorkspaceNotice::class,
                'data' => json_encode(['title' => 'Layanan '.$i, 'message' => 'Pembaruan terjadwal.', 'category' => 'info']), 'read_at' => null, 'created_at' => now(), 'updated_at' => now()], $chunk));
        }
    }

    public function test_csv_uses_same_scope_filters_columns_formula_guard_and_private_expiring_download(): void
    {
        $owner = $this->actor();
        $other = $this->actor();
        $owner->notify(new WorkspaceNotice('=SUM(1,2)', 'Aman dari formula.', 'warning'));
        $owner->notify(new WorkspaceNotice('Tidak dipilih', 'Kategori berbeda.', 'info'));
        $other->notify(new WorkspaceNotice('=SUM(1,2)', 'Rahasia akun lain.', 'warning'));
        $this->actingAs($owner)->post('/account/tables/account.notifications/exports', ['format' => 'csv', 'filters' => ['category' => 'warning'], 'columns' => ['title', 'category']])->assertRedirect();
        $files = array_values(array_filter(Storage::disk('local')->allFiles('table-exports'), fn ($path) => str_ends_with($path, '.csv')));
        $this->assertCount(1, $files);
        $content = Storage::disk('local')->get($files[0]);
        $this->assertStringContainsString("'=SUM(1,2)", $content);
        $this->assertStringNotContainsString('Rahasia akun lain', $content);
        $this->assertStringNotContainsString('Tidak dipilih', $content);
        $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim(substr($content, 3))));
        $this->assertCount(2, $rows);
        $this->assertCount(2, $rows[1]);
        $id = basename($files[0], '.csv');
        $status = app(TableExports::class)->status($owner, $id);
        $this->assertSame('ready', $status['status']);
        $this->get($status['download_url'])->assertOk()->assertDownload();
        $this->actingAs($other)->get($status['download_url'])->assertNotFound();
        $this->actingAs($owner)->get(str_replace('signature=', 'signature=invalid', $status['download_url']))->assertForbidden();
        $owner->revokePermissionTo('system.notifications.export');
        $this->get($status['download_url'])->assertForbidden();
        $owner->givePermissionTo('system.notifications.export');
        $this->travel(61)->minutes();
        $this->get($status['download_url'])->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['event' => 'tables.exported', 'subject_id' => $id]);
    }

    public function test_export_validation_permission_and_formula_variants(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/account/tables/account.notifications/exports', ['format' => 'csv'])->assertForbidden();
        $user->givePermissionTo('system.notifications.export');
        foreach ([['format' => 'xlsx'], ['format' => 'csv', 'columns' => ['password']], ['format' => 'csv', 'search' => 'ab']] as $body) {
            $this->postJson('/account/tables/account.notifications/exports', $body)->assertUnprocessable();
        }
        foreach (['=1+1', '+SUM(A1)', '-1+2', '@SUM(A1)', '  =1', "\t1", "\n=2"] as $value) {
            $this->assertSame("'".$value, app(TableExports::class)->safeCell($value));
        }
        $this->assertSame('Informasi biasa', app(TableExports::class)->safeCell('Informasi biasa'));
    }

    public function test_large_export_uses_queue_and_rechecks_permission_before_building(): void
    {
        Queue::fake();
        $owner = $this->actor();
        $this->notices($owner, 501);
        $id = app(TableExports::class)->start($owner, TableRegistry::NOTIFICATIONS, ['format' => 'csv']);
        Queue::assertPushed(BuildTableExport::class, fn ($job) => $job->connection === 'database' && $job->queue === 'table-exports' && $job->owner === $owner->id);
        $this->assertSame('queued', app(TableExports::class)->status($owner, $id)['status']);
        $job = Queue::pushed(BuildTableExport::class)->first();
        $job->handle(app(TableExports::class));
        $this->assertSame(501, app(TableExports::class)->status($owner, $id)['row_count']);
        $second = app(TableExports::class)->start($owner, TableRegistry::NOTIFICATIONS, ['format' => 'csv']);
        $secondJob = Queue::pushed(BuildTableExport::class)->last();
        $owner->revokePermissionTo('system.notifications.export');
        $secondJob->handle(app(TableExports::class));
        $this->assertSame('failed', Cache::get(app(TableExports::class)->key($owner->id, $second))['status']);
        Storage::disk('local')->assertMissing('table-exports/'.$owner->id.'/'.$second.'.csv');
    }

    public function test_maximum_export_rows_is_enforced_before_queueing(): void
    {
        Queue::fake();
        $owner = $this->actor();
        $this->notices($owner, 10001);
        $this->actingAs($owner)->postJson('/account/tables/account.notifications/exports', ['format' => 'csv'])->assertUnprocessable()->assertJsonValidationErrors('export');
        Queue::assertNothingPushed();
    }

    public function test_pruning_requires_expiry_valid_signature_and_unchanged_owned_file_and_supports_dry_run(): void
    {
        $owner = $this->actor();
        $id = app(TableExports::class)->start($owner, TableRegistry::NOTIFICATIONS, ['format' => 'csv']);
        $path = 'table-exports/'.$owner->id.'/'.$id.'.csv';
        $otherPath = 'table-exports/'.$owner->id.'/'.Str::ulid().'.csv';
        Storage::disk('local')->put($otherPath, 'Berkas tanpa bukti kepemilikan');
        $this->travel(61)->minutes();
        $this->artisan('nusacore:prune-table-exports', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('local')->assertExists($path);
        $this->artisan('nusacore:prune-table-exports')->assertSuccessful();
        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertExists($otherPath);
    }
}
