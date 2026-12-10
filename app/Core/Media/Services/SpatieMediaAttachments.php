<?php

namespace App\Core\Media\Services;

use App\Core\Media\Contracts\ManageMediaAttachment;
use App\Core\Media\DTOs\MediaData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class SpatieMediaAttachments implements ManageMediaAttachment
{
    public function __construct(private OwnedMediaFiles $files) {}

    public function attach(User $actor, Model&HasMedia $owner, UploadedFile $file): MediaData
    {
        return $this->store($actor, $owner, $file);
    }

    public function replace(User $actor, Model&HasMedia $owner, int $id, UploadedFile $file): MediaData
    {
        return $this->store($actor, $owner, $file, $id);
    }

    private function store(User $actor, Model&HasMedia $owner, UploadedFile $file, ?int $id = null): MediaData
    {
        $owner = $this->authorize($actor, $owner, 'updateMedia');
        $collection = $owner->getRegisteredMediaCollections()->firstWhere('name', 'avatar');
        if (! $collection || $collection->collectionSizeLimit || ($collection->diskName && $collection->diskName !== OwnedMediaFiles::DISK) || ($collection->conversionsDiskName && $collection->conversionsDiskName !== OwnedMediaFiles::DISK)) {
            throw new LogicException('Koleksi avatar harus privat dan tidak menghapus media lama otomatis.');
        }
        $uuid = (string) Str::uuid();

        return app(OptimizeImageUpload::class)->using($file, function (UploadedFile $prepared) use ($actor, $owner, $id, $uuid) {
            return DB::transaction(function () use ($actor, $owner, $prepared, $id, $uuid) {
                $locked = $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
                $this->authorize($actor, $locked, 'updateMedia');
                $old = $id === null ? null : $this->find($locked, $id);
                DB::afterRollBack(fn () => $this->compensate($uuid));
                $this->files->mark($uuid);
                $new = $locked->addMedia($prepared)->preservingOriginal()->usingName('Avatar')->usingFileName(Str::uuid().'.webp')
                    ->withProperties(['uuid' => $uuid])->toMediaCollection('avatar', OwnedMediaFiles::DISK);
                if ($old) {
                    $this->retire($old);
                }

                return MediaData::from($new);
            });
        });
    }

    public function remove(User $actor, Model&HasMedia $owner, int $id): void
    {
        $owner = $this->authorize($actor, $owner, 'updateMedia');
        DB::transaction(function () use ($actor, $owner, $id) {
            $locked = $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $locked, 'updateMedia');
            $this->retire($this->find($locked, $id));
        });
    }

    private function retire(Media $media): void
    {
        $media->setCustomProperty('retired_at', now()->utc()->toIso8601String());
        $media->save();
        DB::afterCommit(function () use ($media) {
            try {
                $media->fresh()?->delete();
                $this->files->removeOrphan($media->uuid);
            } catch (Throwable) {
                Log::warning('Pembersihan media lama tertunda; jalankan pemeriksaan media.');
            }
        });
    }

    public function metadata(User $actor, Model&HasMedia $owner, int $id): MediaData
    {
        return MediaData::from($this->find($this->authorize($actor, $owner, 'viewMedia'), $id));
    }

    public function download(User $actor, Model&HasMedia $owner, int $id): StreamedResponse
    {
        $media = $this->find($this->authorize($actor, $owner, 'viewMedia'), $id);

        return Storage::disk(OwnedMediaFiles::DISK)->response($media->getPathRelativeToRoot(), $media->file_name,
            ['Content-Type' => $media->mime_type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorize(User $actor, Model&HasMedia $owner, string $ability): Model&HasMedia
    {
        $owner = $owner->newQuery()->whereKey($owner->getKey())->firstOrFail();
        $actor = User::find($actor->id);
        if (! $actor || ! $actor->is_active || (isset($owner->is_active) && ! $owner->is_active)) {
            throw new AuthorizationException('Akses media tidak diizinkan.');
        }
        Gate::forUser($actor)->authorize($ability, $owner);

        return $owner;
    }

    private function find(Model&HasMedia $owner, int $id): Media
    {
        return $owner->media()->whereKey($id)->where('disk', OwnedMediaFiles::DISK)->where('collection_name', 'avatar')->whereNull('custom_properties->retired_at')->firstOrFail();
    }

    private function compensate(string $uuid): void
    {
        try {
            $this->files->removeOrphan($uuid);
        } catch (Throwable) {
            Log::warning('Pembersihan unggahan gagal tertunda; jalankan pemeriksaan media.');
        }
    }
}
