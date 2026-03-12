<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Events\TaskCreated;
use App\Models\User;
use App\Models\Project;
use App\Models\Tasks;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;


use App\Models\ActivityLog;
use App\Events\TaskTimerUpdated;
use App\Events\ActivityLogCreated;

class TasksController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $tasks = Tasks::with(['project', 'createdBy', 'assignedUsers', 'dependencies'])
            ->when(!$user->hasRole('admin') && !$user->hasRole('project_manager') && !$user->hasRole('auditor'), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->where('created_by', $user->id)
                        ->orWhereHas('assignedUsers', function ($query) use ($user) {
                            $query->where('users.id', $user->id);
                        });
                });
            })
            ->when($request->search, function ($query, $search) {
                $query->where('task_name', 'like', "%{$search}%");
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->priority, function ($query, $priority) {
                $query->where('priority', $priority);
            })
            ->get();

        // Koreksi waktu real-time jika timer sedang berjalan di database
        $tasks->each(function ($task) {
            if ($task->is_timer_running && $task->timer_started_at) {
                $elapsedSinceLastSync = now()->diffInSeconds($task->timer_started_at);
                $task->remaining_seconds = max(0, $task->remaining_seconds - $elapsedSinceLastSync);

                // Pastikan status sinkron dengan status timer
                if ($task->status === 'to_do') {
                    $task->status = 'in_progress';
                }
            }
        });

        return Inertia::render('Manager/Tasks/Index', [
            'tasks' => $tasks,
            'filters' => $request->only(['search', 'status', 'priority']),
        ]);
    }

    public function create(string $role)
    {
        $users = User::whereHas('roles', function ($query) {
            $query->where('role_name', 'staff');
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

        // Pastikan model terbaru dari DB (untuk ambil status default dll)
        $task->refresh();

        event(new TaskCreated($task));

        // FUNGSI KRITIS: Memicu refresh project list di sisi staff secara realtime
        // agar project yang baru saja ditugaskan langsung muncul di dashboard mereka.
        event(new \App\Events\ProjectCreated($task->project->fresh()));

        $role = $user->hasRole('admin') ? 'admin' : 'manager';
        return redirect()->route('tasks.index', compact('role'))->with('success', 'Successfully Create Task');
    }

    public function addMember(string $role, Tasks $tasks, Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);
        if ($tasks->assignedUsers()->where('user_id', $request->user_id)->exists()) {
            return back()->with('error', 'User is duplicate');
        }
        $tasks->assignedUsers()->attach($request->user_id, [
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
        ]);

        // FUNGSI KRITIS: Memicu refresh project list saat member baru ditambahkan ke task
        event(new \App\Events\ProjectCreated($tasks->project->fresh()));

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
        $task = $tasks;

        $task->status = $request->status;
        if ($task->status !== 'in_progress') {
            $task->is_timer_running = false;
            $task->timer_started_at = null;
        }
        $task->save();

        event(new TaskTimerUpdated($task, $user->id, $task->is_timer_running));
        return redirect()->back()->with('success', 'Status successfully updated');
    }

    public function updateTime(string $role, Request $request, Tasks $tasks)
    {
        $user = auth()->user();
        $task = $tasks;

        $validatedData = $request->validate([
            'remaining_seconds' => 'required|numeric|min:0,1',
            'status' => 'nullable|in:pending,to_do,in_progress,in_review,done',
            'is_running' => 'nullable|boolean'
        ]);


        $task->remaining_seconds = (int) round($validatedData['remaining_seconds']);
        $task->is_timer_running = $request->boolean('is_running');
        $task->timer_started_at = $task->is_timer_running ? now() : null;

        if ($task->is_timer_running) {
            $task->status = 'in_progress';
        } elseif (!empty($validatedData['status'])) {
            $task->status = $validatedData['status'];
        }


        $task->save();

        event(new TaskTimerUpdated($task, $user->id, $task->is_timer_running));

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'task' => $task]);
        }

        return back();
    }

    public function completeTask(string $role, Request $request, Tasks $tasks)
    {
        $currentUser = auth()->user();
        $task = $tasks;
        $request->validate([
            'description' => 'required|string|max:500',
            'duration_hours' => 'required|numeric|min:0',
            'activity_date' => 'required|date'
        ]);

        try {
            DB::beginTransaction();

            // Set status menjadi in_review dan stop timer
            $task->update([
                'status' => 'in_review',
                'remaining_seconds' => 0,
                'is_timer_running' => false,
                'timer_started_at' => null
            ]);

            // Buat Log Aktivitas
            $activityLog = ActivityLog::create([
                'user_id' => $currentUser->id,
                'task_id' => $task->id,
                'activity_date' => $request->activity_date,
                'description' => $request->description,
                'duration_hours' => $request->duration_hours,
                'status' => 'pending', // Menunggu persetujuan PM
                'version' => 1,
                'is_current_version' => true
            ]);

            DB::commit();

            // Broadcast ke approval channel agar PM/Auditor melihat log baru secara real-time
            event(new ActivityLogCreated($activityLog));

            // Broadcast ke semua role (termasuk Admin) bahwa tugas sudah selesai & masuk review
            event(new TaskTimerUpdated($task, $currentUser->id, false));

            return redirect()->back()->with('success', 'Task submitted and waiting for PM approval');
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed: ' . $exception->getMessage());
        }
    }

    public function show(string $role, $taskId)
    {
        $taskDetail = Tasks::with('project', 'createdBy', 'dependencies')->find($taskId);
        if ($taskDetail && $taskDetail->is_timer_running && $taskDetail->timer_started_at) {
            $elapsedSinceLastSync = now()->diffInSeconds($taskDetail->timer_started_at);
            $taskDetail->remaining_seconds = max(0, $taskDetail->remaining_seconds - $elapsedSinceLastSync);
        }
        return Inertia::render('Manager/Tasks/Show', ['tasks' => $taskDetail]);
    }

    public function removeMember(string $role, Tasks $task, Request $request)
    {
        $task->assignedUsers()->detach($request->user_id);
        return back()->with('success', 'Member removed');
    }

    public function destroy(string $role, Tasks $task)
    {
        $task->delete();
        return back()->with('success', 'Task deleted');
    }
}
