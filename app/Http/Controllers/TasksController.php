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
use App\Http\Controllers\ActivityRevisions as RevisionController;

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
            ->orderBy('created_at', 'asc')
            ->get();

        $tasks->each(function ($task) use ($user) {
            $assignment = DB::table('task_assignments')
                ->where('task_id', (string)$task->id)
                ->where('user_id', (string)$user->id)
                ->first();

            $task->setAttribute('user_started_at', $assignment ? $assignment->started_at : null);

            // Tentukan leader: user yang paling awal started_at (masih aktif)
            $leader = DB::table('task_assignments')
                ->where('task_id', (string)$task->id)
                ->whereNotNull('started_at')
                ->orderBy('started_at', 'asc')
                ->first();

            $leaderId = $leader ? (string)$leader->user_id : null;
            $currentUserId = (string)$user->id;

            // Jika tidak ada yang aktif di pivot (timer pause),
            // gunakan kolom timer_leader_id dari tabel tasks sebagai fallback
            if (!$leaderId && $task->timer_leader_id) {
                $leaderId = (string)$task->timer_leader_id;
            }

            $isLeader = $leaderId && strtolower($leaderId) === strtolower($currentUserId);

            $task->setAttribute('timer_leader_id', $leaderId);
            $task->setAttribute('is_timer_leader', $isLeader);

            if ($task->is_timer_running && $task->timer_started_at) {
                $elapsedSinceStart = $task->timer_started_at->diffInSeconds(now());
                $task->remaining_seconds = (int) max(0, $task->remaining_seconds - $elapsedSinceStart);
                if ($task->status === 'to_do') {
                    $task->status = 'in_progress';
                }
            }
        });

        return Inertia::render('Manager/Tasks/Index', [
            'tasks' => $tasks->map(function ($task) {
                $data = $task->toArray();
                $data['user_started_at'] = $task->getAttribute('user_started_at');
                $data['is_timer_leader'] = (bool)$task->getAttribute('is_timer_leader');
                // Paksa string agar konsisten dengan perbandingan di frontend
                $data['timer_leader_id'] = $task->getAttribute('timer_leader_id')
                    ? (string)$task->getAttribute('timer_leader_id')
                    : null;
                return $data;
            }),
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
            'estimated_hours' => 'required|numeric|min:0|max:12',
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
        }

        foreach ($validated['assigned_to'] as $assignedUserId) {
            $task->assignedUsers()->attach($assignedUserId, [
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);
        }

        $task->refresh();

        event(new TaskCreated($task));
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

        event(new \App\Events\ProjectCreated($tasks->project->fresh()));

        return back()->with('success', 'Members added');
    }

    public function edit(string $role, Tasks $tasks)
    {
        $users = User::whereHas('roles', function ($query) {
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
            'estimated_hours' => 'required|numeric|min:0|max:12',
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
            'remaining_seconds' => 'required|numeric|min:0',
            'status' => 'nullable|in:pending,to_do,in_progress,in_review,done',
            'is_running' => 'nullable|boolean',
        ]);

        $isRunning = $request->boolean('is_running');

        // DEBUG LOG — hapus setelah bug selesai
        \Illuminate\Support\Facades\Log::debug('[updateTime] user=' . $user->id
            . ' task=' . $task->id
            . ' is_running=' . ($isRunning ? 'true' : 'false')
            . ' status=' . ($validatedData['status'] ?? 'null'));

        $task->remaining_seconds = (int) round($validatedData['remaining_seconds']);
        $task->is_timer_running = $isRunning;

        // Saat running: reset timer_started_at ke now() agar kalkulasi elapsed akurat
        // Saat pause: kosongkan timer_started_at
        $task->timer_started_at = $isRunning ? now() : null;

        if ($isRunning) {
            $task->status = 'in_progress';
            // JANGAN sentuh started_at pivot di sini sama sekali
            // started_at pivot hanya dikelola oleh joinTask() dan leaveTask()
        } elseif (!empty($validatedData['status'])) {
            $task->status = $validatedData['status'];
            // Saat pause: kosongkan started_at pivot user ini — raw DB agar pasti berhasil
            DB::table('task_assignments')
                ->where('task_id', (string) $task->id)
                ->where('user_id', (string) $user->id)
                ->update(['started_at' => null]);
        }

        $task->save();

        // Cek pivot setelah save — untuk debug
        $checkPivot = \Illuminate\Support\Facades\DB::table('task_assignments')
            ->where('task_id', (string) $task->id)
            ->whereNotNull('started_at')
            ->orderBy('started_at', 'asc')
            ->first();
        \Illuminate\Support\Facades\Log::debug('[updateTime] leader_check=' . ($checkPivot ? $checkPivot->user_id : 'NULL'));

        event(new TaskTimerUpdated($task, $user->id, $task->is_timer_running));

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'task' => $task]);
        }

        return back();
    }

    public function joinTask(string $role, Tasks $tasks)
    {
        $user = auth()->user();

        $taskId   = (string) $tasks->id;
        $userId   = (string) $user->id;
        $now      = now();

        // Auto-assign jika belum ada
        $exists = DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->where('user_id', $userId)
            ->exists();

        if (!$exists) {
            DB::table('task_assignments')->insert([
                'task_id'     => $taskId,
                'user_id'     => $userId,
                'assigned_by' => $userId,
                'assigned_at' => $now,
                'started_at'  => null,
            ]);
        }

        // Jika timer global belum jalan, user ini adalah LEADER
        if (!$tasks->is_timer_running) {
            $tasks->update([
                'is_timer_running'  => true,
                'timer_started_at'  => $now,
                'status'            => 'in_progress',
                'timer_leader_id'   => $userId, // Simpan leader ke DB agar persistent saat pause
            ]);
        }

        // Tandai user ini aktif — gunakan raw DB update agar pasti berhasil
        $affected = DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->where('user_id', $userId)
            ->update(['started_at' => $now]);

        // DEBUG LOG
        $check = DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->where('user_id', $userId)
            ->first();

        \Illuminate\Support\Facades\Log::debug(
            '[joinTask] '
                . 'task=' . $taskId
                . ' user=' . $userId
                . ' affected=' . $affected
                . ' started_at=' . ($check ? $check->started_at : 'NULL')
        );

        // Query semua pivot rows untuk task ini — untuk debug
        $allRows = DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->get(['task_id', 'user_id', 'started_at']);
        \Illuminate\Support\Facades\Log::debug('[joinTask] all_rows=' . $allRows->toJson());

        // Query leader
        $leader = DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->whereNotNull('started_at')
            ->orderBy('started_at', 'asc')
            ->first();
        $leaderId = $leader ? (string) $leader->user_id : null;

        \Illuminate\Support\Facades\Log::debug('[joinTask] leaderId=' . ($leaderId ?? 'NULL'));

        $tasks->refresh();

        event(new TaskTimerUpdated($tasks, $user->id, $tasks->is_timer_running, $leaderId));

        return back()->with('success', 'Joined task successfully');
    }

    public function leaveTask(string $role, Tasks $tasks)
    {
        $user = auth()->user();

        // 1. Tentukan siapa Leader SEBELUM ada perubahan
        $leader = DB::table('task_assignments')
            ->where('task_id', (string) $tasks->id)
            ->whereNotNull('started_at')
            ->orderBy('started_at', 'asc')
            ->first();

        $isLeader = $leader && (string) $leader->user_id === (string) $user->id;

        // 2. Reset started_at user ini — raw DB update agar pasti berhasil
        DB::table('task_assignments')
            ->where('task_id', (string) $tasks->id)
            ->where('user_id', (string) $user->id)
            ->update(['started_at' => null]);

        // 3. Jika saya Leader → matikan timer global
        if ($isLeader) {
            if ($tasks->timer_started_at) {
                $elapsed = $tasks->timer_started_at->diffInSeconds(now());
                $tasks->remaining_seconds = max(0, $tasks->remaining_seconds - $elapsed);
            }
            $tasks->is_timer_running = false;
            $tasks->timer_started_at = null;
            $tasks->save();
        }

        // 4. Tentukan leaderId untuk di-broadcast
        if ($isLeader) {
            // LEADER PAUSE:
            // Reset timer_leader_id di DB agar siapapun bisa jadi leader berikutnya
            $tasks->timer_leader_id = null;
            $tasks->save();
            $newLeaderId = null;
        } else {
            // NON-LEADER EXIT:
            // Query siapa leader yang tersisa setelah user ini keluar
            $remainingLeader = DB::table('task_assignments')
                ->where('task_id', (string) $tasks->id)
                ->whereNotNull('started_at')
                ->orderBy('started_at', 'asc')
                ->first();
            $newLeaderId = $remainingLeader ? (string) $remainingLeader->user_id : null;
        }

        // Refresh model agar event membawa data terbaru
        $tasks->refresh();

        event(new TaskTimerUpdated($tasks, $user->id, $tasks->is_timer_running, $newLeaderId));

        return back()->with('success', $isLeader ? 'Task Paused' : 'You left the task');
    }

    public function completeTask(string $role, Request $request, Tasks $tasks)
    {
        $currentUser = auth()->user();
        $task = $tasks;

        $request->validate([
            'description'    => 'required|string|max:500',
            'duration_hours' => 'required|numeric|min:0|max:12',
            'activity_date'  => 'required|date',
        ]);

        // Tentukan apakah user ini adalah leader
        $leader = DB::table('task_assignments')
            ->where('task_id', (string) $task->id)
            ->whereNotNull('started_at')
            ->orderBy('started_at', 'asc')
            ->first();

        $isLeader = $leader && (string) $leader->user_id === (string) $currentUser->id;

        try {
            DB::beginTransaction();

            if ($isLeader) {
                // LEADER submit Done:
                // Stop timer global, ubah status task ke in_review
                $task->update([
                    'status'            => 'in_review',
                    'remaining_seconds' => 0,
                    'is_timer_running'  => false,
                    'timer_started_at'  => null,
                    'timer_leader_id'   => null, // Bersihkan leader saat task selesai
                ]);

                // Reset semua started_at di pivot (semua orang keluar)
                DB::table('task_assignments')
                    ->where('task_id', (string) $task->id)
                    ->update(['started_at' => null]);
            } else {
                // NON-LEADER submit Done:
                // Hanya keluar dari task, timer tetap jalan untuk leader
                DB::table('task_assignments')
                    ->where('task_id', (string) $task->id)
                    ->where('user_id', (string) $currentUser->id)
                    ->update(['started_at' => null]);
            }

            // Buat activity log untuk semua user (leader maupun non-leader)
            $activityLog = ActivityLog::create([
                'user_id'            => $currentUser->id,
                'task_id'            => $task->id,
                'activity_date'      => $request->activity_date,
                'description'        => $request->description,
                'duration_hours'     => $request->duration_hours,
                'status'             => 'pending',
                'version'            => 1,
                'is_current_version' => true,
            ]);

            RevisionController::log($activityLog, 'submitted', 'Initial submission');

            DB::commit();

            // Query leader terbaru setelah perubahan
            $newLeader = DB::table('task_assignments')
                ->where('task_id', (string) $task->id)
                ->whereNotNull('started_at')
                ->orderBy('started_at', 'asc')
                ->first();
            $newLeaderId = $newLeader ? (string) $newLeader->user_id : null;

            $task->refresh();

            event(new ActivityLogCreated($activityLog));
            event(new TaskTimerUpdated($task, $currentUser->id, $task->is_timer_running, $newLeaderId));

            $message = $isLeader
                ? 'Task submitted and waiting for PM approval'
                : 'Activity logged. Timer still running for other members.';

            return redirect()->back()->with('success', $message);
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed: ' . $exception->getMessage());
        }
    }

    public function show(string $role, $taskId)
    {
        $taskDetail = Tasks::with('project', 'createdBy', 'dependencies')->find($taskId);

        if ($taskDetail && $taskDetail->is_timer_running && $taskDetail->timer_started_at) {
            $elapsedSinceLastSync = $taskDetail->timer_started_at->diffInSeconds(now());
            $taskDetail->remaining_seconds = max(0, $taskDetail->remaining_seconds - $elapsedSinceLastSync);
        }

        return Inertia::render('Manager/Tasks/Show', ['tasks' => $taskDetail]);
    }

    public function removeMember(string $role, Tasks $tasks, Request $request)
    {
        $tasks->assignedUsers()->detach($request->user_id);
        return back()->with('success', 'Member removed');
    }

    public function destroy(string $role, Tasks $tasks)
    {
        // Pastikan task hanya bisa dihapus jika statusnya masih 'to_do'
        if ($tasks->status !== 'to_do') {
            return back()->with('error', 'Cannot delete task: Only tasks with "To Do" status can be deleted.');
        }

        // Pastikan task belum memiliki activity logs (catatan kerja)
        if ($tasks->activityLogs()->exists()) {
            return back()->with('error', 'Cannot delete task: This task already has recorded activity logs.');
        }

        try{
            $tasks->delete();
            return back()->with('success', 'Task deleted successfully');
        }catch(\Exception $e){
            return back()->with('error', $e->getMessage());
        }
    }
}
