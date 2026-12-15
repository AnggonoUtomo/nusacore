<?php

namespace Tests\Feature;

use App\Core\Support\ApplicationDataLock;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Queue\Events\JobPopping;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\WorkerIdle;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApplicationDataLockTest extends TestCase
{
    private string $temporary;

    private string $originalStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->temporary = storage_path('app/private/data-lock-test-'.bin2hex(random_bytes(8)));
        $this->app->useStoragePath($this->temporary);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        (new Filesystem)->deleteDirectory($this->temporary);
        parent::tearDown();
    }

    private function exclusiveAvailable(): bool
    {
        $lock = app(ApplicationDataLock::class);
        try {
            $handle = $lock->acquire(exclusive: true, seconds: 0);
            $lock->release($handle);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function test_web_request_holds_shared_lock_and_releases_it_after_response(): void
    {
        Route::get('/_data-lock-test', fn () => response()->json(['exclusive_available' => $this->exclusiveAvailable()]));
        $this->get('/_data-lock-test')->assertOk()->assertJson(['exclusive_available' => false]);
        $this->assertTrue($this->exclusiveAvailable());
    }

    public function test_real_queue_lifecycle_holds_lock_until_the_job_finishes(): void
    {
        $job = $this->createMock(Job::class);
        Event::dispatch(new JobProcessing('database', $job));
        $this->assertFalse($this->exclusiveAvailable());
        Event::dispatch(new JobProcessed('database', $job));
        $this->assertTrue($this->exclusiveAvailable());
    }

    public function test_reservation_is_fenced_and_an_empty_queue_releases_the_lock(): void
    {
        Event::dispatch(new JobPopping('database', 'table-exports'));
        $this->assertFalse($this->exclusiveAvailable());
        Event::dispatch(new WorkerIdle('database', 'table-exports', new WorkerOptions));
        $this->assertTrue($this->exclusiveAvailable());
    }
}
