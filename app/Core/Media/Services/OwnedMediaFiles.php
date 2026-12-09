<?php

namespace App\Core\Media\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class OwnedMediaFiles
{
    public const DISK = 'media_private';

    public function mark(string $uuid): void
    {
        Storage::disk(self::DISK)->put($uuid.'/.nusacore-media', json_encode(['uuid' => $uuid, 'created_at' => time()], JSON_THROW_ON_ERROR));
    }

    /** Penanda server dan jalur kanonis wajib cocok sebelum penghapusan direktori. */
    public function marker(string $uuid): ?array
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }
        $disk = Storage::disk(self::DISK);
        $root = realpath($disk->path(''));
        $target = realpath($disk->path($uuid));
        if (! $root || ! $target || is_link($disk->path($uuid)) || ! str_starts_with(strtolower($target), strtolower(rtrim($root, '\\/').DIRECTORY_SEPARATOR))) {
            return null;
        }
        $path = $uuid.'/.nusacore-media';
        if (! $disk->exists($path) || $disk->size($path) > 256 || is_link($disk->path($path))) {
            return null;
        }
        $marker = json_decode($disk->get($path), true);

        return is_array($marker) && ($marker['uuid'] ?? null) === $uuid && is_int($marker['created_at'] ?? null) ? $marker : null;
    }

    public function removeOrphan(string $uuid): bool
    {
        if (! $this->marker($uuid) || Media::where('uuid', $uuid)->exists()) {
            return false;
        }

        return Storage::disk(self::DISK)->deleteDirectory($uuid);
    }
}
