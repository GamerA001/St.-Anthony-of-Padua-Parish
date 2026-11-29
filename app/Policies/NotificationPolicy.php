<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPolicy
{
    public function view(User $user, DatabaseNotification $notification): bool
    {
        return $this->owns($user, $notification);
    }

    public function markAsRead(User $user, DatabaseNotification $notification): bool
    {
        return $this->owns($user, $notification);
    }

    public function delete(User $user, DatabaseNotification $notification): bool
    {
        return false;
    }

    private function owns(User $user, DatabaseNotification $notification): bool
    {
        return $user->isActiveAndVerified()
            && $notification->notifiable_type === $user->getMorphClass()
            && (int) $notification->notifiable_id === (int) $user->getKey();
    }
}