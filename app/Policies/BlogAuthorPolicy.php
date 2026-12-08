<?php

namespace App\Policies;

use App\Models\BlogAuthor;
use App\Models\User;

class BlogAuthorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, BlogAuthor $author): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, BlogAuthor $author): bool
    {
        return $user->isSuperAdmin();
    }
}
