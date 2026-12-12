<?php

namespace Tests\Feature;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\AuditLog\Infrastructure\SpatieAuditAction;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\Support\ActivityLogStatus;
use Spatie\Activitylog\Support\Config;
use Tests\TestCase;

class SpatieAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_activitylog_persists_existing_schema_with_two_actors(): void
    {
        $operator = User::factory()->create();
        $effective = User::factory()->create();
        $row = ['id' => (string) Str::ulid(), 'actor_id' => $operator->id, 'effective_actor_id' => $effective->id, 'impersonation_session_id' => (string) Str::ulid(), 'source' => 'web', 'module' => 'ApplicationShell', 'event' => 'notifications.marked_read', 'subject_type' => 'notification', 'subject_id' => (string) Str::ulid(), 'old_values' => null, 'new_values' => json_encode(['changed' => 1]), 'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()];
        $activity = app(RecordAudit::class)->execute($row);
        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertTrue($activity->exists);
        $this->assertDatabaseHas('audit_logs', ['id' => $row['id'], 'actor_id' => $operator->id, 'effective_actor_id' => $effective->id, 'impersonation_session_id' => $row['impersonation_session_id']]);
        $this->assertSame(['changed' => 1], json_decode(DB::table('audit_logs')->where('id', $row['id'])->value('new_values'), true));
        $this->assertFalse(Schema::hasTable('activity_log'));
    }

    private function payload(): array
    {
        return ['id' => (string) Str::ulid(), 'actor_id' => null, 'effective_actor_id' => null, 'impersonation_session_id' => null, 'source' => 'console', 'module' => 'AuditLog', 'event' => 'audit_logs.pruned', 'subject_type' => 'audit_log_retention', 'subject_id' => 'retention', 'old_values' => null, 'new_values' => json_encode(['deleted' => 0]), 'context' => json_encode(['critical' => true]), 'created_at' => now()->utc()->toIso8601String()];
    }

    public function test_spatie_callbacks_execute_and_buffer_cannot_defer_security_audit(): void
    {
        config(['activitylog.buffer.enabled' => true]);
        $observed = null;
        LogActivityAction::beforeLogging(function ($activity) use (&$observed): void {
            $observed = $activity->getProperty('nusacore')['event'];
        });
        try {
            $record = app(RecordAudit::class)->execute($this->payload());
            $this->assertSame('audit_logs.pruned', $observed);
            $this->assertDatabaseHas('audit_logs', ['id' => $record->id]);
            $this->assertTrue(Str::isUlid($record->id));
        } finally {
            LogActivityAction::clearBeforeLoggingCallbacks();
        }
    }

    public function test_failed_or_disabled_logging_rolls_back_domain_transaction(): void
    {
        $before = User::count();
        app(ActivityLogStatus::class)->disable();
        try {
            DB::transaction(function (): void {
                User::factory()->create();
                app(RecordAudit::class)->execute($this->payload());
            });
            $this->fail('Audit wajib tidak boleh dilewati');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Audit wajib', $e->getMessage());
        } finally {
            app(ActivityLogStatus::class)->enable();
        }
        $this->assertSame($before, User::count());
        $this->mock(SpatieAuditAction::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Kegagalan penyimpanan uji'));
        try {
            DB::transaction(function (): void {
                User::factory()->create();
                app(RecordAudit::class)->execute($this->payload());
            });
            $this->fail('Audit gagal wajib membatalkan transaksi');
        } catch (\RuntimeException $e) {
            $this->assertSame('Kegagalan penyimpanan uji', $e->getMessage());
        }
        $this->assertSame($before, User::count());
    }

    public function test_audit_cannot_be_updated_deleted_or_cleaned_through_package_defaults(): void
    {
        $record = app(RecordAudit::class)->execute($this->payload());
        foreach (['save', 'delete'] as $method) {
            try {
                $record->event = 'diganti';
                $record->$method();
                $this->fail('Audit harus tetap tidak dapat diubah');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('Catatan audit', $e->getMessage());
            }
        }
        try {
            Config::cleanActivityLogAction()->execute(1);
            $this->fail('Pembersih generik harus ditutup');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('dinonaktifkan', $e->getMessage());
        }
        $this->artisan('activitylog:clean', ['--force' => true, '--days' => 1])->expectsOutputToContain('Pembersihan generik audit dinonaktifkan')->assertFailed();
        $this->assertDatabaseHas('audit_logs', ['id' => $record->id, 'event' => 'audit_logs.pruned']);
    }

    public function test_direct_package_calls_without_filtered_nusacore_payload_fail_safely(): void
    {
        $before = DB::table('audit_logs')->count();
        try {
            activity()->withProperties(['password' => 'nilai-uji-tidak-boleh-disimpan'])->log('Tidak sesuai kontrak');
            $this->fail('Helper mentah wajib ditolak');
        } catch (\LogicException $e) {
            $this->assertStringNotContainsString('nilai-uji-tidak-boleh-disimpan', $e->getMessage());
        }
        $this->assertSame($before, DB::table('audit_logs')->count());
    }
}
