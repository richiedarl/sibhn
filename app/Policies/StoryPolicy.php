<?php

namespace App\Policies;

use App\Models\Story;
use App\Models\User;

class StoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, Story $story): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, Story $story): bool
    {
        return $user->isContentEditor();
    }
}
