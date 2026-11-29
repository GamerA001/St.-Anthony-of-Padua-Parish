<?php

namespace App\Policies;

use App\Models\Clergy;
use App\Models\User;

class ClergyPolicy
{
    public function viewAny (User $user): bool
    {
        return $user->isActiveAndVerified();
    }
    
    public function create (User $user): bool
    {
        return $user->isActiveAndVerified();
    }

    public function update (User $user, Clergy $clergy): bool
    {
        return $user->isActiveAndVerified();
    }

    /**
     * Hindi deletable ang clergies (status ay auto base sa end_at).
     */
    public function delete(User $user, Clergy $clergy): bool
    {
        return false;
    }
}
