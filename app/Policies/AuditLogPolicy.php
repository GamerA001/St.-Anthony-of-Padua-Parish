<?php

namespace App\Policies;

use App\Models\User;

class AuditLogPolicy
{
    /**
     * viewAny lang. Walang create, update, o delete: system lang ang nagsusulat ng logs.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActiveAndVerified();
    }
}