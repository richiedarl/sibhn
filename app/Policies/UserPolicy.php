<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        if (! $user->isSuperAdmin() || $user->id === $target->id) {
            return false;
        }

        if ($target->role === User::ROLE_SUPER_ADMIN && $target->is_active && User::activeSuperAdminCount($target->id) < 1) {
            return false;
        }

        return true;
    }
}
