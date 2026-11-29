<?php

namespace App\Http\Middleware;

use App\Support\Messages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class InactivityTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $now = now()->getTimestamp();
        $last_activity_at = $request->session()->get('last_activity_at');

        if ($last_activity_at !== null
            && ($now - (int) $last_activity_at) > (int) config('parish.inactivity_seconds')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(Messages::FLASH_ERROR, Messages::INACTIVITY);
        }

        $request->session()->put('last_activity_at', $now);

        return $next($request);
    }
}