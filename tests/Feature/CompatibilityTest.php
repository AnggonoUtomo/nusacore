<?php

namespace Tests\Feature;

use App\Core\Application\Queries\ApplicationVersion;
use App\Core\Application\Queries\CheckCompatibility;
use App\Core\Support\MigrationPaths;
use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class CompatibilityTest extends TestCase
{
    public function test_about_reports_version_as_json_without_writing_configuration(): void
    {
        $before = hash_file('sha256', base_path('.env'));
        $this->artisan('nusacore:about', ['--json' => true])
            ->expectsOutputToContain('"schema_version": 13')
            ->expectsOutputToContain('"blueprint_version": "1.0.2"')
            ->assertSuccessful();
        $this->assertSame($before, hash_file('sha256', base_path('.env')));
    }

    private function fixture(): string
    {
        $root = storage_path('framework/testing/task021-'.Str::ulid());
        File::ensureDirectoryExists($root);
        foreach (['composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'nusacore.json'] as $file) {
            File::copy(base_path($file), $root.'/'.$file);
        }
        foreach (app(MigrationPaths::class)->files() as $file) {
            $relative = ltrim(substr($file, strlen(base_path())), '/\\');
            File::ensureDirectoryExists(dirname($root.'/'.$relative));
            File::copy($file, $root.'/'.$relative);
        }
        $npm = json_decode(File::get(base_path('package.json')), true);
        foreach (array_keys(array_merge($npm['dependencies'], $npm['devDependencies'])) as $name) {
            File::ensureDirectoryExists($root.'/node_modules/'.$name);
            File::copy(base_path('node_modules/'.$name.'/package.json'), $root.'/node_modules/'.$name.'/package.json');
        }
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));

        return $root;
    }

    private function checks(string $root, string $node = '24.12.0'): array
    {
        return array_column(app(CheckCompatibility::class)($root, $node), null, 'key');
    }

    public function test_compatible_versions_dependencies_and_schema_pass_without_writes(): void
    {
        $before = DB::table('migrations')->get()->toJson();
        $root = $this->fixture();
        $checks = $this->checks($root);
        $this->assertSame(['healthy'], array_values(array_unique(array_column($checks, 'status'))));
        $this->assertCount(5, $checks);
        $this->assertSame($before, DB::table('migrations')->get()->toJson());
        $this->artisan('nusacore:about')->expectsOutputToContain('Cetak biru')->assertSuccessful();
    }

    public function test_invalid_missing_or_mismatched_manifests_fail_safely(): void
    {
        $root = $this->fixture();
        foreach (['{rahasia-manifest', json_encode(['product' => 'NusaCore', 'version' => '9.0.0', 'blueprint_version' => '1.0.2', 'schema_version' => 13]), json_encode(['product' => 'NusaCore', 'version' => '1.0.0', 'blueprint_version' => '1.0.2', 'schema_version' => 1])] as $contents) {
            File::put($root.'/nusacore.json', $contents);
            $checks = $this->checks($root);
            $this->assertSame('critical', $checks['compatibility.manifest']['status']);
            $this->assertStringNotContainsString('rahasia-manifest', json_encode($checks));
        }
        File::delete($root.'/nusacore.json');
        $this->assertSame('critical', $this->checks($root)['compatibility.manifest']['status']);
        try {
            app(ApplicationVersion::class)->read($root);
            $this->fail('Manifest hilang harus ditolak');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString($root, $e->getMessage());
        }
    }

    public function test_missing_mismatched_or_forbidden_php_dependencies_are_rejected(): void
    {
        $root = $this->fixture();
        $composer = json_decode(File::get($root.'/composer.json'), true);
        $composer['require']['php'] = '>=99.0';
        File::put($root.'/composer.json', json_encode($composer));
        $this->assertSame('critical', $this->checks($root)['compatibility.php_dependencies']['status']);
        $composer['require']['laravel/boost'] = '*';
        File::put($root.'/composer.json', json_encode($composer));
        $this->assertSame('critical', $this->checks($root)['compatibility.forbidden_packages']['status']);
        File::delete($root.'/composer.lock');
        $this->assertSame('critical', $this->checks($root)['compatibility.php_dependencies']['status']);
    }

    public function test_lock_or_installed_node_drift_and_old_runtime_are_rejected(): void
    {
        $root = $this->fixture();
        foreach (['20.19.0', '22.0.0'] as $old) {
            $this->assertSame('critical', $this->checks($root, $old)['compatibility.node_dependencies']['status']);
        }
        File::put($root.'/node_modules/react/package.json', json_encode(['version' => '0.0.1']));
        $this->assertSame('critical', $this->checks($root)['compatibility.node_dependencies']['status']);
        $lock = json_decode(File::get($root.'/package-lock.json'), true);
        $lock['packages']['node_modules/@laravel/vite-plugin-wayfinder'] = ['version' => '1.0.0'];
        File::put($root.'/package-lock.json', json_encode($lock));
        $this->assertSame('critical', $this->checks($root)['compatibility.forbidden_packages']['status']);
    }

    public function test_pending_migration_fails_without_applying_it(): void
    {
        $root = $this->fixture();
        $directory = $root.'/app/Modules/System/Impersonation/database/migrations';
        File::move($directory.'/2026_12_12_000012_create_impersonation_sessions.php', $directory.'/2099_01_01_000012_pending.php');
        $this->assertSame('critical', $this->checks($root)['compatibility.schema']['status']);
        $this->assertFalse(DB::table('migrations')->where('migration', '2099_01_01_000012_pending')->exists());
    }

    public function test_doctor_returns_failure_for_compatibility_and_about_hides_raw_errors(): void
    {
        $this->mock(SystemDiagnostics::class)->shouldReceive('inspect')->once()->andReturn(['checks' => [], 'summary' => ['critical' => 0]]);
        $this->mock(CheckCompatibility::class)->shouldReceive('__invoke')->once()->andReturn([['key' => 'compatibility.manifest', 'name' => 'Manifest', 'status' => 'critical', 'message' => 'Ketidakcocokan', 'advice' => 'Tinjau manual', 'values' => []]]);
        $this->artisan('nusacore:doctor', ['--json' => true])->expectsOutputToContain('"critical": 1')->assertFailed();
        $this->mock(ApplicationVersion::class)->shouldReceive('read')->once()->andThrow(new RuntimeException('Manifest versi tidak tersedia atau tidak sah.'));
        $this->artisan('nusacore:about')->expectsOutputToContain('Manifest versi tidak tersedia')->assertFailed();
    }
}
