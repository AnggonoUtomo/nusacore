<?php

namespace Tests\Feature;

use App\Core\Application\Queries\CheckInstallation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SetupFailureTest extends TestCase
{
    public function test_connection_failure_is_critical_without_revealing_raw_error(): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('getDriverName')->once()->andThrow(new RuntimeException('rahasia-koneksi-uji'));
        DB::shouldReceive('connection')->once()->andReturn($connection);
        Http::fake(['*' => Http::response(['status' => 'OK'])]);
        $results = app(CheckInstallation::class)();
        $database = collect($results)->firstWhere('name', 'PostgreSQL');
        $this->assertSame('critical', $database['status']);
        $this->assertStringNotContainsString('rahasia-koneksi-uji', json_encode($results));
    }

    public function test_production_setup_refuses_mutation(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('nusacore:setup')
            ->expectsOutputToContain('Pemasangan produksi memerlukan prosedur')
            ->assertFailed();
    }
}
