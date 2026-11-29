<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActiveAndVerified();
    }

    public function create(User $user): bool
    {
        return $user->isActiveAndVerified();
    }

    // Opsyonal ang $gallery: tinatawag din ito sa class level (Gate::allows('update', Gallery::class)).
    public function update(User $user, ?Gallery $gallery = null): bool
    {
        return $user->isActiveAndVerified();
    }

    public function delete(User $user, ?Gallery $gallery = null): bool
    {
        return $user->isActiveAndVerified();
    }
}