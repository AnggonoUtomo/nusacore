<?php

namespace Tests\Feature;

use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media_private');
        Relation::morphMap(['media_test_owner' => MediaTestOwner::class]);
        Gate::policy(MediaTestOwner::class, MediaTestOwnerPolicy::class);
    }

    private function owner(): MediaTestOwner
    {
        return MediaTestOwner::findOrFail(User::factory()->create()->id);
    }

    public function test_private_upload_ulid_owner_safe_metadata_and_authorized_download(): void
    {
        $owner = $this->owner();
        $service = app(ManageMediaAttachment::class);
        $data = $service->attach($owner, $owner, UploadedFile::fake()->image('foto.png', 80, 80));
        $media = Media::findOrFail($data->id);
        $this->assertIsInt($media->id);
        $this->assertTrue(Str::isUlid($media->model_id));
        $this->assertSame($owner->id, $media->model->id);
        $this->assertSame('media_private', $media->disk);
        $this->assertSame('image/webp', $data->mimeType);
        $this->assertSame(['id', 'name', 'mimeType', 'size'], array_keys((array) $data));
        Storage::disk('media_private')->assertExists($media->getPathRelativeToRoot());
        $response = $service->download($owner, $owner, $data->id);
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        ob_start();
        $response->sendContent();
        $contents = ob_get_clean();
        $this->assertSame(Storage::disk('media_private')->get($media->getPathRelativeToRoot()), $contents);
        $this->expectException(\LogicException::class);
        $media->getUrl();
    }

    public function test_wrong_content_extension_size_and_dimensions_are_rejected_without_writes(): void
    {
        $owner = $this->owner();
        $files = [UploadedFile::fake()->createWithContent('foto.png', '<?php echo 1;'),
            UploadedFile::fake()->image('foto.jpg')->mimeType('image/png'),
            UploadedFile::fake()->image('foto.png')->size(2049),
            UploadedFile::fake()->image('foto.png', 4097, 1),
            UploadedFile::fake()->createWithContent('foto.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')];
        // Gambar JPEG yang diberi ekstensi PNG harus ditolak berdasarkan isinya.
        $jpeg = UploadedFile::fake()->image('asli.jpg');
        $files[1] = UploadedFile::fake()->createWithContent('palsu.png', file_get_contents($jpeg->getPathname()));
        foreach ($files as $file) {
            try {
                app(ManageMediaAttachment::class)->attach($owner, $owner, $file);
                $this->fail('Unggahan salah diterima.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('file', $exception->errors());
            }
        }
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('media_private')->allFiles());
    }

    public function test_other_actor_other_media_inactive_actor_and_deleted_owner_are_denied(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $service = app(ManageMediaAttachment::class);
        $data = $service->attach($owner, $owner, UploadedFile::fake()->image('foto.png'));
        foreach (['metadata', 'download', 'remove'] as $method) {
            try {
                $service->$method($other, $owner, $data->id);
                $this->fail('Akses orang lain diterima.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }
        try {
            $service->metadata($other, $other, $data->id);
            $this->fail('Media pemilik lain ditemukan.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }
        $owner->forceFill(['is_active' => false])->save();
        try {
            $service->metadata($owner, $owner, $data->id);
            $this->fail('Aktor nonaktif diterima.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $owner->forceFill(['is_active' => true])->save();
        $owner->delete();
        $this->expectException(ModelNotFoundException::class);
        $service->metadata($owner, $owner, $data->id);
    }

    public function test_failed_replacement_preserves_old_media_and_cleans_partial_file(): void
    {
        $owner = $this->owner();
        $service = app(ManageMediaAttachment::class);
        $old = $service->attach($owner, $owner, UploadedFile::fake()->image('lama.png'));
        $before = Storage::disk('media_private')->allFiles();
        $this->app->bind(Filesystem::class, function () {
            return new class(app(Factory::class)) extends Filesystem
            {
                public function add(string $file, Media $media, ?string $targetFileName = null): bool
                {
                    Storage::disk($media->disk)->put($media->uuid.'/parsial', 'terputus');
                    throw new RuntimeException('Simulasi penyimpanan gagal.');
                }
            };
        });
        try {
            $service->replace($owner, $owner, $old->id, UploadedFile::fake()->image('baru.png'));
            $this->fail('Simulasi tidak gagal.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        $this->assertSame($old->id, $service->metadata($owner, $owner, $old->id)->id);
        $this->assertSame(1, Media::count());
        $this->assertSame($before, Storage::disk('media_private')->allFiles());
    }

    public function test_outer_transaction_rollback_keeps_original_and_removes_new_file(): void
    {
        $owner = $this->owner();
        $service = app(ManageMediaAttachment::class);
        $old = $service->attach($owner, $owner, UploadedFile::fake()->image('lama.png'));
        $before = Storage::disk('media_private')->allFiles();
        try {
            DB::transaction(function () use ($service, $owner, $old) {
                $service->replace($owner, $owner, $old->id, UploadedFile::fake()->image('baru.png'));
                throw new RuntimeException('Simulasi transaksi pemilik dibatalkan.');
            });
        } catch (RuntimeException) {
        }
        $this->assertSame(1, Media::count());
        $this->assertSame($before, Storage::disk('media_private')->allFiles());
        $this->assertSame($old->id, $service->metadata($owner, $owner, $old->id)->id);
    }

    public function test_successful_replacement_and_removal_clean_owned_files(): void
    {
        $owner = $this->owner();
        $service = app(ManageMediaAttachment::class);
        $old = $service->attach($owner, $owner, UploadedFile::fake()->image('lama.png'));
        $path = Media::findOrFail($old->id)->getPathRelativeToRoot();
        $new = $service->replace($owner, $owner, $old->id, UploadedFile::fake()->image('baru.png'));
        $this->assertNotSame($old->id, $new->id);
        Storage::disk('media_private')->assertMissing($path);
        $this->assertSame(1, Media::count());
        $service->remove($owner, $owner, $new->id);
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('media_private')->allFiles());
    }

    public function test_cleanup_simulation_skips_active_recent_and_unowned_paths(): void
    {
        $disk = Storage::disk('media_private');
        $orphan = (string) Str::uuid();
        $recent = (string) Str::uuid();
        $unowned = (string) Str::uuid();
        foreach ([$orphan => now()->subDays(2)->timestamp, $recent => now()->timestamp] as $uuid => $time) {
            $disk->put($uuid.'/.nusacore-media', json_encode(['uuid' => $uuid, 'created_at' => $time]));
            $disk->put($uuid.'/foto.png', 'uji');
        }
        $disk->put($unowned.'/catatan.txt', 'jangan dihapus');
        $owner = $this->owner();
        app(ManageMediaAttachment::class)->attach($owner, $owner, UploadedFile::fake()->image('aktif.png'));
        $this->artisan('nusacore:media-cleanup', ['--dry-run' => true])->expectsOutputToContain('Kandidat yatim: 1')->assertSuccessful();
        $disk->assertExists($orphan.'/foto.png');
        $this->artisan('nusacore:media-cleanup', ['--execute' => true])->expectsConfirmation('Hapus berkas yatim milik NusaCore yang melewati 24 jam?', 'yes')->assertSuccessful();
        $disk->assertMissing($orphan.'/foto.png');
        $disk->assertExists([$recent.'/foto.png', $unowned.'/catatan.txt']);
        $this->assertSame(1, Media::count());
    }

    public function test_all_three_supported_image_formats_and_missing_policy(): void
    {
        $owner = $this->owner();
        $service = app(ManageMediaAttachment::class);
        foreach (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'] as $extension => $mime) {
            $data = $service->attach($owner, $owner, UploadedFile::fake()->image('foto.'.$extension));
            $this->assertSame('image/webp', $data->mimeType);
        }
        Gate::policy(MediaTestOwner::class, \stdClass::class);
        $this->expectException(AuthorizationException::class);
        $service->attach($owner, $owner, UploadedFile::fake()->image('ditolak.png'));
    }

    public function test_cleanup_cancellation_and_production_execution_are_rejected(): void
    {
        $disk = Storage::disk('media_private');
        $uuid = (string) Str::uuid();
        $disk->put($uuid.'/.nusacore-media', json_encode(['uuid' => $uuid, 'created_at' => now()->subDays(2)->timestamp]));
        $this->artisan('nusacore:media-cleanup', ['--execute' => true])->expectsConfirmation('Hapus berkas yatim milik NusaCore yang melewati 24 jam?', 'no')->assertSuccessful();
        $disk->assertExists($uuid.'/.nusacore-media');
        $this->app['env'] = 'production';
        $this->artisan('nusacore:media-cleanup', ['--execute' => true])->assertFailed();
        $disk->assertExists($uuid.'/.nusacore-media');
    }
}

class MediaTestOwner extends User implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'users';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar');
    }
}

class MediaTestOwnerPolicy
{
    public function viewMedia(User $actor, MediaTestOwner $owner): bool
    {
        return $actor->id === $owner->id;
    }

    public function updateMedia(User $actor, MediaTestOwner $owner): bool
    {
        return $this->viewMedia($actor, $owner);
    }
}
