<?php

namespace App\Policies;

use App\Models\Programme;
use App\Models\User;

class ProgrammePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, Programme $programme): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, Programme $programme): bool
    {
        return $user->isContentEditor();
    }
}
