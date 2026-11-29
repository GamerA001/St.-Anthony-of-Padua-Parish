<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\ClientIp;
use Illuminate\Http\Request;

class AuditLogService
{
    public function log (User $user, string $action, string $target_table, Request $request): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'email_address' => mb_substr($user->email, 0, 255),
            'ip_address' => mb_substr(ClientIp::get($request), 0, 200),
            'device_model' => $this->parseDevice((string) $request->userAgent()),
            'target_table' => mb_substr($target_table, 0, 100),
            'action' => mb_substr($action, 0, 255),
            'logged_at' => now(),
        ]);
    }

    /**
     * Simpleng regex para sa browser + OS. Max 200 chars.
     */
    public function parseDevice (string $user_agent): string
    {
        $browser = match(true)
        {
            preg_match('/Edg(e|A|iOS)?\//i', $user_agent) === 1 => 'Edge',
            preg_match('/OPR\/|Opera/i', $user_agent) === 1 => 'Opera',
            preg_match('/Firefox|FxiOS/i', $user_agent) === 1 => 'Firefox',
            preg_match('/Chrome|CriOS/i', $user_agent) === 1 => 'Chrome',
            preg_match('/Safari/i', $user_agent) === 1 => 'Safari',
            preg_match('/MSIE|Trident/i', $user_agent) === 1 => 'Internet Explorer',
            default => 'Unknown browser',
        };

        $os = match (true)
        {
            preg_match('/Windows/i', $user_agent) === 1 => 'Windows',
            preg_match('/Android/i', $user_agent) === 1 => 'Android',
            preg_match('/iPhone|iPad|iPod/i', $user_agent) === 1 => 'iOS',
            preg_match('/Macintosh|Mac OS X/i', $user_agent) === 1 => 'macOS',
            preg_match('/CrOS/i', $user_agent) === 1 => 'ChromeOS',
            preg_match('/Linux/i', $user_agent) === 1 => 'Linux',
            default => 'Unknown OS',
        };

        return mb_substr("{$browser} on {$os}", 0, 200);
    }
}
