<?php

namespace App\Core\Media\Contracts;

use App\Core\Media\DTOs\MediaData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ManageMediaAttachment
{
    public function attach(User $actor, Model&HasMedia $owner, UploadedFile $file): MediaData;

    public function replace(User $actor, Model&HasMedia $owner, int $id, UploadedFile $file): MediaData;

    public function remove(User $actor, Model&HasMedia $owner, int $id): void;

    public function metadata(User $actor, Model&HasMedia $owner, int $id): MediaData;

    public function download(User $actor, Model&HasMedia $owner, int $id): StreamedResponse;
}
