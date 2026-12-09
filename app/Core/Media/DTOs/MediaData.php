<?php

namespace App\Core\Media\DTOs;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class MediaData
{
    public function __construct(public int $id, public string $name, public string $mimeType, public int $size) {}

    public static function from(Media $media): self
    {
        return new self($media->id, 'Avatar', $media->mime_type, $media->size);
    }
}
