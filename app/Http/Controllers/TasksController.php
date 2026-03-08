<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Project;
use App\Models\Tasks;
use Inertia\Inertia;


class TasksController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Tasks::with(['project', 'createdBy', 'assignedUsers', 'dependencies'])
            ->when($request->search, function ($query, $search) {
                $query->where('task_name', 'like', "%{$search}%");
            })->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })->when($request->priority, function ($query, $priority) {
                $query->where('priority', $priority);
            })->get();
        return Inertia::render('Manager/Tasks/Index', [
            'tasks' => $tasks,
            'filters' => $request->only(['search', 'status', 'priority']),
        ]);
    }


    public function create(string $role)
    {
        $users = User::whereHas('roles', function ($query) {
            $query->where('role_name', '!=', 'admin');
        })->get();

        $project = Project::all();
        $tasks = Tasks::all('id', 'task_name');


        return Inertia::render('Manager/Tasks/Create', [
            'users' => $users,
            'project' => $project,
            'tasks' => $tasks
        ]);
    }


    public function store(string $role, Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_name' => 'required|string|max:100',
            'priority' => 'required|in:low,medium,high,urgent',
            'description' => 'nullable|string',
            'estimated_hours' => 'required|numeric|min:0|max:999.99',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'assigned_to' => 'required|array',
            'assigned_to.*' => 'required|exists:users,id',
            'dependencies' => 'nullable|array',
            'dependencies.*' => 'exists:tasks,id',
        ]);

        $task = Tasks::create([
            'project_id' => $validated['project_id'],
            'task_name' => $validated['task_name'],
            'priority' => $validated['priority'],
            'description' => $validated['description'],
            'estimated_hours' => $validated['estimated_hours'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'created_by' => $user->id,
        ]);

        if ($request->has('dependencies')) {
            $task->dependencies()->attach($request->dependencies);
        };


        foreach ($validated['assigned_to'] as $assignedUserId) {
            $task->assignedUsers()->attach($assignedUserId, [
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);
        }

        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        return redirect()->route('tasks.index', compact('role'))->with('success', 'Successfully Create Task');
    }

    public function addMember(string $role, Tasks $tasks, Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        if ($tasks->assignedUsers()->where('user_id', $request->user_id)->exists()) {
            return back()->with('error', 'User is duplicate');
        }


        $tasks->assignedUsers()->attach($request->user_id, [
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
        ]);

        return back()->with('success', 'Members added');
    }



    public function edit(string $role, Tasks $tasks)
    {
        $users =  User::whereHas('roles', function ($query) {
            $query->where('role_name', '!=', 'admin');
        })->get();
        $tasks->load('project', 'assignedUsers', 'dependencies');
        return Inertia::render('Manager/Tasks/Edit', [
            'tasks' => $tasks,
            'projects' => Project::all(),
            'users' => $users,
            'allTask' => Tasks::where('id', '!=', $tasks->id)->get(['id', 'task_name']),
        ]);
    }


    public function update(string $role, Request $request, Tasks $tasks)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_name' => 'required|string|max:100',
            'priority' => 'required|in:low,medium,high,urgent',
            'description' => 'nullable|string',
            'estimated_hours' => 'required|numeric|min:0|max:999.99',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'assigned_to' => 'required|array',
            'assigned_to.*' => 'required|exists:users,id',
            'dependencies' => 'nullable|array',
            'dependencies.*' => 'exists:tasks,id',
        ]);

        $tasks->update($validated);
        $tasks->dependencies()->sync($request->dependencies ?? []);


        $tasks->assignedUsers()->syncWithPivotValues($validated['assigned_to'], [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        return redirect()->route('tasks.index', compact('role'))->with('success', 'Task successfully updated');
    }


    public function updateStatus(string $role, Request $request, Tasks $tasks)
    {
        $user = auth()->user();
        $role = $user->hasRole('admin') ? 'admin' : 'manager';
        if ($request->status === 'in_progress') {
            $notFinished = $tasks->dependencies()->where('status', '!=', 'done')->exists();
            if ($notFinished) {
                return redirect()->route('tasks.index', compact('role'))->with('error', 'Task has unfinished dependencies');
            }
        }
        $tasks->update(['status' => $request->status]);
        return redirect()->route('tasks.index', compact('role'))->with('success', 'success ');
    }


    public function show(string $role, $task)
    {
        $task = Tasks::with('project', 'createdBy', 'dependencies')->find($task);
        return Inertia::render('Manager/Tasks/Show', [
            'tasks' => $task,
        ]);
    }

    public function removeMember(string $role, Tasks $tasks, Request $request){
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $tasks->assignedUsers()->detach($request->user_id);

        return back()->with('success', 'Member removed');
    }



    public function destroy(string $role, Tasks $tasks)
    {
        $user = auth()->user();
        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        try {
            $project = $tasks->project;

            if ($project && $project->status === 'active') {
                return redirect()
                    ->route('tasks.index', compact('role'))
                    ->with('error', 'Task cannot be  deleted because project is active');
            }

            $tasks->delete();

            return redirect()
                ->route('tasks.index', compact('role'))
                ->with('success', 'Task deleted successfully');
        } catch (\Exception $e) {
            return redirect()
                ->route('tasks.index', compact('role'))
                ->with('error', $e->getMessage());
        }
    }
}
