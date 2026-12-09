<?php

use App\Core\Media\Services\PrivateMediaPathGenerator;
use App\Core\Media\Services\PrivateMediaUrlGenerator;

return [
    'disk_name' => 'media_private',
    'max_file_size' => 2 * 1024 * 1024,
    'path_generator' => PrivateMediaPathGenerator::class,
    'url_generator' => PrivateMediaUrlGenerator::class,
    'image_driver' => 'gd',
    'queue_conversions_by_default' => false,
];
