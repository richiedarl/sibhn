<?php

namespace App\Policies;

use App\Models\GalleryFolder;
use App\Models\User;

class GalleryFolderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, GalleryFolder $galleryFolder): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, GalleryFolder $galleryFolder): bool
    {
        return $user->isContentEditor();
    }
}
