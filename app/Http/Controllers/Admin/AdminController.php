<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

use App\Models\User;
use App\Models\Project;
use App\Models\Tasks;

class AdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_users' => User::count(),
                'pending_approvals' => User::where('status', 'pending')->count(),
                'active_projects' => Project::count(),
                'total_tasks' => Tasks::count(),
            ],
            'recent_users' => User::latest()->take(5)->get(),
        ]);
    }
}
