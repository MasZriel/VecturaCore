<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

use App\Models\Project;
use App\Models\Tasks;

class ManagerController extends Controller
{
    public function index()
    {
        return Inertia::render('Manager/Dashboard', [
            'stats' => [
                'total_projects' => Project::count(),
                'active_tasks' => Tasks::where('status', 'in_progress')->count(),
                'completed_tasks' => Tasks::where('status', 'done')->count(),
                'pending_tasks' => Tasks::where('status', 'pending')->count(),
            ],
            'recent_projects' => Project::with('created_by')->latest()->take(5)->get(),
        ]);
    }
}
