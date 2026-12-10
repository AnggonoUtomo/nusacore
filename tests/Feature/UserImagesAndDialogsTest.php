<?php

namespace Tests\Feature;

use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Core\Media\Services\OptimizeImageUpload;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class UserImagesAndDialogsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_avatar_is_private_webp_resized_without_retaining_original_bytes(): void
    {
        Storage::fake('media_private');
        $user = User::factory()->create();
        $source = UploadedFile::fake()->image('source.png', 1200, 800);
        $size = $source->getSize();
        $data = app(ManageMediaAttachment::class)->attach($user, $user, $source);
        $media = $user->media()->findOrFail($data->id);
        $bytes = Storage::disk('media_private')->get($media->getPathRelativeToRoot());
        $dimensions = getimagesizefromstring($bytes);
        $this->assertSame('image/webp', $data->mimeType);
        $this->assertSame('image/webp', $dimensions['mime']);
        $this->assertSame([512, 341], [$dimensions[0], $dimensions[1]]);
        $this->assertLessThan($size, strlen($bytes));
        $this->assertSame(strlen($bytes), $data->size);
        $this->assertSame('media_private', $media->disk);
        $this->assertStringEndsWith('.webp', $media->file_name);
        $this->assertTrue(is_file($source->getPathname()));
    }

    public function test_small_transparent_source_is_not_upscaled_and_metadata_is_not_kept(): void
    {
        $image = imagecreatetruecolor(20, 10);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        $source = UploadedFile::fake()->createWithContent('alpha.png', $bytes.'TEST_ONLY_SOURCE_METADATA');
        app(OptimizeImageUpload::class)->using($source, function (UploadedFile $prepared): void {
            $dimensions = getimagesize($prepared->getPathname());
            $this->assertSame([20, 10], [$dimensions[0], $dimensions[1]]);
            $this->assertSame('image/webp', $dimensions['mime']);
            $decoded = imagecreatefromwebp($prepared->getPathname());
            $this->assertSame(127, (imagecolorat($decoded, 0, 0) >> 24) & 127);
            $this->assertStringNotContainsString('TEST_ONLY_SOURCE_METADATA', $prepared->getContent());
        });
    }

    public function test_prepared_temporary_file_is_removed_when_storage_callback_fails(): void
    {
        $path = null;
        $source = UploadedFile::fake()->image('source.jpg', 900, 600);
        try {
            app(OptimizeImageUpload::class)->using($source, function (UploadedFile $prepared) use (&$path): void {
                $path = $prepared->getPathname();
                $this->assertFileExists($path);
                throw new RuntimeException('Simulasi gagal simpan.');
            });
            $this->fail('Kegagalan harus diteruskan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi gagal simpan.', $exception->getMessage());
        }
        $this->assertNotNull($path);
        $this->assertFileDoesNotExist($path);
        $this->assertFileExists($source->getPathname());
    }

    public function test_direct_user_detail_returns_the_table_with_an_authorized_popup_target(): void
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo(Permission::findOrCreate('system.users.view', 'web'));
        $target = User::factory()->create();
        $this->actingAs($actor)->get('/system/users/'.$target->id)->assertInertia(fn (Assert $page) => $page
            ->component('Users/Index')->where('selectedUser.id', $target->id)->where('table.tableId', 'system.users')->missing('selectedUser.password'));
        $actor->revokePermissionTo('system.users.view');
        $this->get('/system/users/'.$target->id)->assertForbidden();
    }
}
