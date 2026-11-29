<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class NotificationService
{
    /**
     * Notification type na ise-save ng Laravel (class name). Batch 5 ang gagawa ng class.
     */
    public const CLERGY_SERVICE_TYPE = 'App\\Notifications\\ClergyReachedServiceNotification';

    /**
     * Mark as read (own lang). Missing at hindi-sa-kanya ay parehong AuthorizationException
     * para walang malalaman tungkol sa existence ng notification ng iba.
     *
     * @throws AuthorizationException
     */
    public function markAsRead(User $user, string $notification_id): void
    {
        $notification = DatabaseNotification::query()->whereKey($notification_id)->first();

        if ($notification === null) {
            throw new AuthorizationException();
        }

        Gate::forUser($user)->authorize('markAsRead', $notification);

        $notification->markAsRead();
    }

    /**
     * Tatawagin ng ClergyService::create (Batch 5) kapag may bagong clergy.
     */
    public function markClergyServiceNoticesRead(User $user): void
    {
        DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->where('type', self::CLERGY_SERVICE_TYPE)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }
}