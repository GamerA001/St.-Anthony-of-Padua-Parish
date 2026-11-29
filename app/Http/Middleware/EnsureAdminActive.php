<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Messages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isActiveAndVerified())
        {
            return $next($request);
        }
        
        $message = ($user instanceof User && $user->status == User::STATUS_FORMER)
            ? Messages::REMOVED
            : Messages::ERROR;

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(Messages::FLASH_ERROR, $message);
    }
}
