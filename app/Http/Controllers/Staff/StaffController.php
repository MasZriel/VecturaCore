<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

use App\Models\Tasks;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class StaffController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        return Inertia::render('Staff/Dashboard', [
            'stats' => [
                'my_tasks' => $user->tasks()->count(),
                'active_tasks' => $user->tasks()->where('status', 'in_progress')->count(),
                'completed_tasks' => $user->tasks()->where('status', 'done')->count(),
                'total_hours' => ActivityLog::where('user_id', $user->id)->where('status', 'approved')->sum('duration_hours'),
            ],
            'recent_logs' => ActivityLog::with('task')->where('user_id', $user->id)->latest()->take(5)->get(),
        ]);
    }
}
