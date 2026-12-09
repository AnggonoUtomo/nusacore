<?php

namespace App\Core\Media\Services;

use Illuminate\Support\Str;
use LogicException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

final class PrivateMediaPathGenerator implements PathGenerator
{
    public function getPath(Media $media): string
    {
        if (! Str::isUuid($media->uuid)) {
            throw new LogicException('Identitas penyimpanan media tidak sah.');
        }

        return $media->uuid.'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getPath($media).'conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getPath($media).'responsive/';
    }
}
