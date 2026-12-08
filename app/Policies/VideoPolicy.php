<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, Video $video): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, Video $video): bool
    {
        return $user->isContentEditor();
    }
}
