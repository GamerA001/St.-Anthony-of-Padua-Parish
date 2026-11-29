<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class RateLimitService
{
    public function keys (string $prefix, string $email_hash, string $ip): array
    {
        return [
            "{$prefix}:ip:{$ip}",
            "{$prefix}:email:{$email_hash}",
            "{$prefix}:combined:{$email_hash}:{$ip}",
        ];
    }

    public function isLocked(array $keys): bool
    {
        $now = now()->getTimestamp();

        foreach($keys as $key)
        {
            if ((int) Cache::get($key.':lock_until', 0) > $now)
            {
                return true;
            }
        }

        return false;
    }

    public function hit (array $keys): void
    {
        foreach ($keys as $key)
        {
            $this->hitOne($key);
        }
    }

    public function clear (array $keys): void
    {
        foreach ($keys as $key)
        {
            Cache::forget($key.':count');
        }
    }

    public function resetLadder (array $keys): void
    {
        foreach ($keys as $key)
        {
            Cache::forget($key.':level');
            Cache::forget($key.':lock_until');
        }
    }

    private function hitOne (string $key): void
    {
        $now = now()->getTimestamp();

        // Naka-lock na: huwag nang mag-escalate habang naka-lock.
        if ((int) Cache::get($key . ':lock_until', 0) > $now)
        {
            return;
        }

        $decay = (int) config('parish.decay_seconds');
        $count_key = $key . ':count';

        // add() para may fixed TTL (900s); ang increment ay hindi nagre-refresh ng TTL.
        Cache::add($count_key, 0, $decay);
        $count = Cache::increment($count_key);

        if ($count === false)
        {
            // Nag expire ang key sa pagitan ng add at increment.
            Cache::put($count_key, 1, $decay);
            $count = 1;
        }
        
        if ((int) $count < (int) config('parish.max_attempts'))
        {
            return;
        }

        $ladder = config ('parish.lockout_ladder_seconds');
        $level = (int) Cache::get($key.':level', 0) + 1;
        $duration = (int) $ladder[min($level, count($ladder)) - 1];

        Cache::put($key.':lock_until', $now + $duration, $duration);
        // Nakatira ang level hanggang lock_until + 24h (clean window).

        Cache::put($key.':level', $level, $duration + (int) config('parish.lockout_clean_window'));
        Cache::forget($count_key);
    }
}
