<?php

namespace Tests\Feature;

use App\Core\Media\Providers\MediaServiceProvider;
use App\Core\Modules\ModuleCatalog;
use Tests\TestCase;

class ModuleCatalogTest extends TestCase
{
    private function manifest(string $key): array
    {
        return ['key' => $key, 'name' => 'Modul uji', 'namespace' => 'App\Modules\Testing\Example', 'version' => '1.0.0', 'enabled' => true, 'providers' => [], 'dependencies' => [], 'routes' => [], 'permissions' => [], 'navigation' => [], 'features' => [], 'health' => [], 'capabilities' => []];
    }

    public function test_discovery_covers_core_and_modules_in_deterministic_dependency_order(): void
    {
        $catalog = app(ModuleCatalog::class);
        $actual = $catalog->all();
        $this->assertCount(11, $actual);
        $this->assertArrayHasKey('core.media', $actual);
        $this->assertArrayHasKey('system.system-health', $actual);
        $a = $this->manifest('example.alpha');
        $b = $this->manifest('example.beta');
        $a['dependencies'] = ['example.beta'];
        $this->assertSame(['example.beta', 'example.alpha'], array_keys($catalog->validate([$a, $b])));
        $this->assertSame($catalog->validate([$a, $b]), $catalog->validate([$b, $a]));
    }

    public function test_invalid_manifest_contracts_fail_closed_without_raw_metadata(): void
    {
        $a = $this->manifest('example.alpha');
        $b = $this->manifest('example.beta');
        $invalid = [[$a, $a], [array_replace($a, ['dependencies' => ['missing.module']])], [array_replace($a, ['providers' => ['NoSuchProvider']])], [array_replace($a, ['permissions' => ['invalid']])], [array_replace($a, ['enabled' => 'yes'])], [array_replace($a, ['dependencies' => ['example.beta']]), array_replace($b, ['dependencies' => ['example.alpha']])], [array_replace($a, ['navigation' => [['route' => 'unknown', 'label' => 'Test', 'icon' => 'home', 'group' => 'Sistem', 'permission' => 'unknown.permission.view']]])], [array_replace($a, ['permissions' => ['example.resource.view']]), array_replace($b, ['permissions' => ['example.resource.view']])]];
        foreach ($invalid as $definitions) {
            try {
                app(ModuleCatalog::class)->validate($definitions);
                $this->fail('Manifest tidak sah harus ditolak.');
            } catch (\LogicException $e) {
                $this->assertNotSame('', $e->getMessage());
                $this->assertStringNotContainsString('NoSuchProvider', $e->getMessage());
            }
        }
        $this->expectException(\LogicException::class);
        app(ModuleCatalog::class)->validateNavigation(fn () => false);
    }

    public function test_identity_and_duplicate_provider_are_validated(): void
    {
        $a = $this->manifest('example.alpha');
        $b = $this->manifest('example.beta');
        $a['providers'] = $b['providers'] = [MediaServiceProvider::class];
        foreach ([[array_replace($a, ['namespace' => '../../secret'])], [array_replace($a, ['version' => 'anything'])], [$a, $b]] as $invalid) {
            try {
                app(ModuleCatalog::class)->validate($invalid);
                $this->fail('Identitas/provider tidak sah harus ditolak.');
            } catch (\LogicException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }
}
