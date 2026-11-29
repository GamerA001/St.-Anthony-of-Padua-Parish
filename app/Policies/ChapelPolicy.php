<?php

namespace App\Policies;

use App\Models\Chapel;
use App\Models\User;

class ChapelPolicy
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
    public function update(User $user, Chapel $chapel): bool
    {
        return $user->isActiveAndVerified();
    }

    /**
     * Walang delete: soft-status (disabled) lang.
     */
    public function delete(User $user, Chapel $chapel): bool
    {
        return false;
    }
}