<?php

namespace App\Core\Media\Services;

use App\Core\Media\Rules\AvatarUpload;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class OptimizeImageUpload
{
    public const MAX_EDGE = 512;

    public const QUALITY = 80;

    public function using(UploadedFile $source, Closure $store): mixed
    {
        AvatarUpload::extension($source);
        $image = @imagecreatefromstring($source->getContent());
        if ($image === false) {
            throw ValidationException::withMessages(['file' => 'Gambar tidak dapat dibaca. Pilih gambar lain.']);
        }
        $scale = min(1, self::MAX_EDGE / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) floor(imagesx($image) * $scale));
        $height = max(1, (int) floor(imagesy($image) * $scale));
        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            throw new RuntimeException('Gambar belum dapat diproses.');
        }
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        if (! imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image))) {
            throw new RuntimeException('Gambar belum dapat diproses.');
        }
        $path = tempnam(sys_get_temp_dir(), 'nusacore-image-');
        if ($path === false) {
            throw new RuntimeException('Penyimpanan sementara gambar tidak tersedia.');
        }
        try {
            // Periksa hasilnya juga: GD dapat mengembalikan true meskipun keluaran gagal.
            if (! @imagewebp($canvas, $path, self::QUALITY) || ! filesize($path) || (@getimagesize($path)['mime'] ?? null) !== 'image/webp') {
                throw new RuntimeException('Kompresi gambar belum berhasil.');
            }

            return $store(new UploadedFile($path, 'gambar.webp', 'image/webp', null, true));
        } finally {
            unset($image, $canvas);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
