<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class FreshInstallationBootstrapTest extends TestCase
{
    public function test_cli_boots_before_the_first_application_key_is_generated(): void
    {
        $root = dirname(__DIR__, 2);
        $process = new Process([PHP_BINARY, $root.'/artisan', 'list', '--raw'], $root, [
            'APP_ENV' => 'testing',
            'APP_KEY' => '',
            'APP_CONFIG_CACHE' => $root.'/storage/framework/task028-missing-config.php',
            'SESSION_DRIVER' => 'file',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
        ]);
        $process->setTimeout(20);
        $process->run();

        $this->assertTrue($process->isSuccessful(), $process->getOutput().$process->getErrorOutput());
        $this->assertStringContainsString('key:generate', $process->getOutput());
        $this->assertStringContainsString('nusacore:setup', $process->getOutput());
    }
}
