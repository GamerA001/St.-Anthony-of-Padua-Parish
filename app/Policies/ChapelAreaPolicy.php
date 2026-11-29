<?php

namespace App\Policies;

use App\Models\ChapelArea;
use App\Models\User;

class ChapelAreaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActiveAndVerified();
    }

    public function create(User $user): bool
    {
        return $user->isActiveAndVerified();
    }

    // Sakop din ang disable at enable.
    public function update(User $user, ChapelArea $area): bool
    {
        return $user->isActiveAndVerified();
    }

    /**
     * Walang delete: soft-status (disabled) lang.
     */
    public function delete(User $user, ChapelArea $area): bool
    {
        return false;
    }
}