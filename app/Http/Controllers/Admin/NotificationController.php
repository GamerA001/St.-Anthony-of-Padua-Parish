<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Support\Messages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $id, NotificationService $notifications): RedirectResponse
    {
        try {
            $notifications->markAsRead($request->user(), $id);
        } catch (AuthorizationException) {
            return redirect()->route('admin.dashboard')
                ->with(Messages::FLASH_ERROR, Messages::ERROR);
        }

        return redirect()->route('admin.dashboard');
    }
}