<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Tasks;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ActivityLogsController extends Controller
{
    public function index(string $role, Request $request)
    {
        $user = auth()->user();
        
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $logs = ActivityLog::query()
            ->with(['task.project'])
            ->where('user_id', $user->id)
            ->where('is_current_version', true)
            ->when($search, function ($query, $search) {
                $query->whereHas('task', function ($q) use ($search) {
                    $q->where('task_name', 'like', "%{$search}%");
                });
            })
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('activity_date', [$startDate, $endDate]);
            })
            ->latest('activity_date')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Staff/Log/Index', [
            'logs' => $logs,
            'filters' => $request->only(['search', 'start_date', 'end_date'])
        ]);
    }

    public function store(string $role, Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'task_id' => 'required|exists:tasks,id',
            'activity_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'duration_hours' => 'required|numeric|min:0|max:12',
        ]);

        $date = Carbon::parse($validated['activity_date'])->toDateString();

        // Validasi total jam per hari (max 12 jam)
        $totalHoursToday = ActivityLog::where('user_id', $user->id)
            ->where('activity_date', $date)
            ->where('is_current_version', true)
            ->sum('duration_hours');

        if (($totalHoursToday + $validated['duration_hours']) > 12) {
            return redirect()->back()->with('error', "Total working hours for {$date} cannot exceed 12 hours. You have already logged {$totalHoursToday} hours.");
        }

        try {
            DB::transaction(function () use ($user, $validated, $date, $request) {
                ActivityLog::create([
                    'user_id' => $user->id,
                    'task_id' => $validated['task_id'],
                    'activity_date' => $date,
                    'description' => $validated['description'],
                    'duration_hours' => $validated['duration_hours'],
                    'status' => 'pending', // Level 1 Approval
                    'version' => 1,
                    'is_current_version' => true,
                ]);

                // Opsional: Update task status ke in_review jika log ini menandakan task selesai
                if ($request->mark_as_done) {
                    $task = Tasks::find($validated['task_id']);
                    $task->update(['status' => 'in_review', 'remaining_seconds' => 0]);
                }
            });

            return redirect()->back()->with('success', 'Activity log submitted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to save activity log: ' . $e->getMessage());
        }
    }

    public function update(string $role, Request $request, ActivityLog $activityLog)
    {
        $user = auth()->user();

        if ($activityLog->user_id !== $user->id) {
            abort(403);
        }

        if ($activityLog->status === 'approved') {
            return redirect()->back()->with('error', 'Approved logs cannot be revised.');
        }

        $validated = $request->validate([
            'description' => 'required|string|max:1000',
            'duration_hours' => 'required|numeric|min:0|max:12',
        ]);

        $date = $activityLog->activity_date;

        // Validasi total jam (hitung ulang dengan durasi baru)
        $otherLogsHours = ActivityLog::where('user_id', $user->id)
            ->where('activity_date', $date)
            ->where('is_current_version', true)
            ->where('id', '!=', $activityLog->id)
            ->sum('duration_hours');

        if (($otherLogsHours + $validated['duration_hours']) > 12) {
            return redirect()->back()->with('error', "Total working hours for {$date} cannot exceed 12 hours. Other logs sum to {$otherLogsHours} hours.");
        }

        try {
            DB::transaction(function () use ($activityLog, $validated) {
                // Simpan versi lama: Matikan flag is_current_version
                $activityLog->update(['is_current_version' => false]);

                // Buat versi baru
                ActivityLog::create([
                    'user_id' => $activityLog->user_id,
                    'task_id' => $activityLog->task_id,
                    'activity_date' => $activityLog->activity_date,
                    'description' => $validated['description'],
                    'duration_hours' => $validated['duration_hours'],
                    'status' => 'pending', // Kembali ke PM untuk direview ulang
                    'version' => $activityLog->version + 1,
                    'is_current_version' => true,
                ]);
            });

            return redirect()->back()->with('success', 'Activity log revised and resubmitted.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to revise log: ' . $e->getMessage());
        }
    }
}
