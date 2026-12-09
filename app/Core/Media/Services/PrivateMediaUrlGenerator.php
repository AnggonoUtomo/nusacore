<?php

namespace App\Core\Media\Services;

use DateTimeInterface;
use LogicException;
use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

final class PrivateMediaUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        throw new LogicException('Media privat harus dibaca melalui layanan berizin pemilik.');
    }

    public function getTemporaryUrl(DateTimeInterface $expiration, array $options = []): string
    {
        return $this->getUrl();
    }

    public function getBaseMediaDirectoryUrl(): string
    {
        return $this->getUrl();
    }

    public function getResponsiveImagesDirectoryUrl(): string
    {
        return $this->getUrl();
    }
}
