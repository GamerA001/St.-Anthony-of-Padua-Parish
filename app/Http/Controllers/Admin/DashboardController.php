<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();

        return view('admin.dashboard', [
            'user' => $user,
            'stats' => $dashboard->getStats(),
            'reminders' => $dashboard->getReminders($user),
            'recent_logs' => $dashboard->getRecentLogs(),
        ]);
    }
}