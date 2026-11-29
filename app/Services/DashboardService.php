<?php

namespace App\Services;

use App\Models\Album;
use App\Models\AuditLog;
use App\Models\Chapel;
use App\Models\Clergy;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * Bilang ng active items. Gumagana kahit walang laman ang tables (0).
     *
     * @return array{clergies: int, albums: int, chapels: int}
     */
    public function getStats(): array
    {
        return [
            'clergies' => Clergy::where('status', 'active')->count(),
            'albums' => Album::count(),
            'chapels' => Chapel::where('status', 'active')->count(),
        ];
    }

    /**
     * 5 pinakabagong audit logs lang (read-only).
     */
    public function getRecentLogs(): Collection
    {
        return AuditLog::latest('logged_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    /**
     * (a) unread 3-year notifications, (b) birthdays today, (c) sacerdotal anniversaries today.
     *
     * @return array{clergy_notices: Collection, birthdays: Collection, sacerdotal: Collection}
     */
    public function getReminders(User $user): array
    {
        $today = today();

        $clergy_notices = $user->notifications()
            ->whereNull('read_at')
            ->where('type', NotificationService::CLERGY_SERVICE_TYPE)
            ->get();

        $birthdays = Clergy::active()
            ->whereNotNull('birthdate')
            ->whereMonth('birthdate', $today->month)
            ->whereDay('birthdate', $today->day)
            ->orderBy('clergy_name')
            ->get(['id', 'clergy_name']);

        $sacerdotal = Clergy::active()
            ->whereNotNull('sacerdotal_date')
            ->whereMonth('sacerdotal_date', $today->month)
            ->whereDay('sacerdotal_date', $today->day)
            ->orderBy('clergy_name')
            ->get(['id', 'clergy_name']);

        return [
            'clergy_notices' => $clergy_notices,
            'birthdays' => $birthdays,
            'sacerdotal' => $sacerdotal,
        ];
    }
}