<?php

namespace App\Core\Media\Rules;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class AvatarUpload
{
    public static function extension(UploadedFile $file): string
    {
        Validator::make(['file' => $file], ['file' => ['required', 'file', 'image', 'max:2048', 'dimensions:max_width=4096,max_height=4096']],
            ['file.required' => 'Pilih gambar avatar.', 'file.file' => 'Unggahan tidak sah.', 'file.image' => 'Avatar harus berupa gambar JPEG, PNG atau WebP.',
                'file.max' => 'Ukuran avatar paling besar 2 MiB.', 'file.dimensions' => 'Dimensi avatar paling besar 4096 × 4096 piksel.'])->validate();
        $allowed = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
        $mime = $file->getMimeType();
        $image = @getimagesize($file->getPathname());
        if (! isset($allowed[$mime]) || ($image['mime'] ?? null) !== $mime || ! in_array(strtolower($file->getClientOriginalExtension()), $allowed[$mime], true)) {
            throw ValidationException::withMessages(['file' => 'Isi dan ekstensi avatar harus sesuai: JPEG, PNG atau WebP.']);
        }

        return $allowed[$mime][0];
    }
}
