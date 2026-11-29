<?php

use App\Http\Middleware\EnsureAdminActive;
use App\Http\Middleware\InactivityTimeout;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Messages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/auth.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'ensure.admin.active' => EnsureAdminActive::class,
            'inactivity.timeout' => InactivityTimeout::class,
        ]);

        // cloudflared tunnel
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Para sa walang session sa protected route: /login na may generic error.
        $middleware->redirectGuestsTo(function (Request $request) {
            if (! $request->expectsJson())
            {
                $request->session()->flash(Messages::FLASH_ERROR, Messages::ERROR);
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
