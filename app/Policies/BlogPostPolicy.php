<?php

namespace App\Policies;

use App\Models\BlogPost;
use App\Models\User;

class BlogPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, BlogPost $post): bool
    {
        return $user->isContentEditor();
    }

    public function preview(User $user, BlogPost $post): bool
    {
        return $user->isContentEditor();
    }

    public function submitReview(User $user, BlogPost $post): bool
    {
        return $user->isContentEditor();
    }

    public function duplicate(User $user, BlogPost $post): bool
    {
        return $user->isContentEditor();
    }

    public function approve(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function publish(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function schedule(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function unpublish(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function feature(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user, BlogPost $post): bool
    {
        return $user->isSuperAdmin();
    }
}
