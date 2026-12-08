<?php

namespace App\Policies;

use App\Models\BlogCategory;
use App\Models\User;

class BlogCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, BlogCategory $category): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, BlogCategory $category): bool
    {
        return $user->isSuperAdmin();
    }
}
