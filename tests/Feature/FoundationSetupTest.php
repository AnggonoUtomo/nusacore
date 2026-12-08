<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationSetupTest extends TestCase
{
    public function test_setup_refuses_unattended_mutation(): void
    {
        $this->artisan('nusacore:setup', ['--no-interaction' => true])
            ->expectsOutputToContain('Gunakan --check')
            ->assertFailed();
    }

    public function test_check_reports_prerequisites_without_starting_installation(): void
    {
        $this->artisan('nusacore:setup', ['--check' => true])
            ->expectsOutputToContain('Pemeriksaan pemasangan NusaCore')
            ->expectsOutputToContain('Tidak ada perubahan')
            ->assertSuccessful();
    }
}
