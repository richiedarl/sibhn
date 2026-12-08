<?php

namespace App\Policies;

use App\Models\ImpactRecord;
use App\Models\User;

class ImpactRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function create(User $user): bool
    {
        return $user->isContentEditor();
    }

    public function update(User $user, ImpactRecord $impactRecord): bool
    {
        return $user->isContentEditor();
    }

    public function delete(User $user, ImpactRecord $impactRecord): bool
    {
        return $user->isContentEditor();
    }
}
