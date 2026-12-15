<?php

namespace Tests\Feature;

use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupArchive;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupStore;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupArchiveTest extends TestCase
{
    private string $temporary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporary = storage_path('app/private/backup-test-'.bin2hex(random_bytes(8)));
        mkdir($this->temporary, 0700, true);
        config(['backup.root' => $this->temporary]);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->temporary);
        parent::tearDown();
    }

    public function test_large_archive_round_trip_and_wrong_key_rejection(): void
    {
        $plain = random_bytes(2200000);
        file_put_contents($this->temporary.'/source', $plain);
        $archive = app(BackupArchive::class);
        $archive->encrypt($this->temporary.'/source', $this->temporary.'/encrypted');
        $this->assertStringNotContainsString(substr($plain, 0, 100), file_get_contents($this->temporary.'/encrypted'));
        $archive->decrypt($this->temporary.'/encrypted', $this->temporary.'/restored');
        $this->assertSame($plain, file_get_contents($this->temporary.'/restored'));
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->expectException(RuntimeException::class);
        $archive->decrypt($this->temporary.'/encrypted', $this->temporary.'/wrong-key');
    }

    public function test_truncated_ciphertext_is_rejected(): void
    {
        file_put_contents($this->temporary.'/source', 'database');
        $archive = app(BackupArchive::class);
        $archive->encrypt($this->temporary.'/source', $this->temporary.'/encrypted');
        $bytes = file_get_contents($this->temporary.'/encrypted');
        file_put_contents($this->temporary.'/encrypted', substr($bytes, 0, -10));
        $this->expectException(RuntimeException::class);
        $archive->decrypt($this->temporary.'/encrypted', $this->temporary.'/bad');
    }

    public function test_archive_cannot_escape_staging_directory(): void
    {
        $zip = new ZipArchive;
        $zip->open($this->temporary.'/bad.zip', ZipArchive::CREATE);
        $zip->addFromString('database.dump', 'db');
        $zip->addFromString('media/../../escaped', 'escape');
        $zip->addFromString('manifest.json', json_encode(['format' => 1, 'files' => ['database.dump' => hash('sha256', 'db'), 'media/../../escaped' => hash('sha256', 'escape')]]));
        $zip->close();
        mkdir($this->temporary.'/stage');
        $this->expectException(RuntimeException::class);
        app(BackupArchive::class)->extract($this->temporary.'/bad.zip', $this->temporary.'/stage');
    }

    public function test_catalog_rejects_tampering_and_paths(): void
    {
        $store = app(BackupStore::class);
        $store->write('schedule', ['enabled' => true]);
        $this->assertSame(['enabled' => true], $store->read('schedule'));
        $json = json_decode(file_get_contents($store->path('schedule.json')), true);
        $json['payload'] = '{"enabled":false}';
        file_put_contents($store->path('schedule.json'), json_encode($json));
        $this->expectException(RuntimeException::class);
        $store->read('schedule');
    }

    public function test_only_server_generated_paths_are_allowed(): void
    {
        $this->expectException(RuntimeException::class);
        app(BackupStore::class)->path('../.env');
    }

    public function test_public_directory_cannot_be_used_for_archives(): void
    {
        config(['backup.root' => public_path()]);
        $this->expectException(RuntimeException::class);
        app(BackupStore::class)->root();
    }

    public function test_malformed_manifest_is_rejected_as_an_archive_error(): void
    {
        $zip = new ZipArchive;
        $zip->open($this->temporary.'/bad.zip', ZipArchive::CREATE);
        $zip->addFromString('manifest.json', 'broken json');
        $zip->close();
        $this->expectException(RuntimeException::class);
        app(BackupArchive::class)->extract($this->temporary.'/bad.zip', $this->temporary.'/stage');
    }
}
