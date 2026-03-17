<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

use App\Models\ActivityLog;
use App\Models\SystemLog;

class AuditorController extends Controller
{
    public function index()
    {
        return Inertia::render('Auditor/Dashboard', [
            'stats' => [
                'total_activity_logs' => ActivityLog::count(),
                'pending_approvals' => ActivityLog::where('status', 'pending')->count(),
                'approved_activities' => ActivityLog::where('status', 'approved')->count(),
                'system_logs' => SystemLog::count(),
            ],
            'recent_approvals' => ActivityLog::with(['user', 'task'])->where('status', 'pending')->latest()->take(5)->get(),
        ]);
    }
}
