<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Project;
use App\Models\Tasks;
use Inertia\Inertia;

class TasksController extends Controller
{
    public function index()
    {

        $tasks = Tasks::with(['project', 'createdBy', 'assignedUsers'])->get();
        return Inertia::render('Manager/Tasks/Index', [
            'tasks' => $tasks,
        ]);
    }


    public function create(string $role)
    {
        $users = User::whereHas('roles', function ($query) {
            $query->where('role_name', '!=', 'admin');
        })->get();

        $project = Project::all();

        return Inertia::render('Manager/Tasks/Create', [
            'users' => $users,
            'project' => $project,
        ]);
    }


    public function store(string $role, Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_name' => 'required|string|max:100',
            'priority' => 'required|in:low,medium,high,urgent',
            'estimated_hours' => 'required|numeric|min:0|max:999.99',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'assigned_to' => 'required|array',
            'assigned_to.*' => 'required|exists:users,id'
        ]);

        $task = Tasks::create([
            'project_id' => $validated['project_id'],
            'task_name' => $validated['task_name'],
            'priority' => $validated['priority'],
            'estimated_hours' => $validated['estimated_hours'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'created_by' => $user->id,
        ]);


        foreach ($validated['assigned_to'] as $assignedUserId) {
            $task->assignedUsers()->attach($assignedUserId, [
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);
        }

        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        return redirect()->route('tasks.index', compact('role'))->with('success', 'Successfully Create Task');
    }

    public function show(string $role, $task)
    {
        $task = Tasks::with('project', 'createdBy')->find($task);
        return Inertia::render('Manager/Tasks/Show', [
            'tasks' => $task,
        ]);
    }
}
