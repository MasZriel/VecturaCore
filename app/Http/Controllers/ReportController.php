<?php

namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Tasks;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $projectId = $request->input('project_id');
        $userId = $request->input('user_id');

        $userWorkHours = $this->getUserWorkHours($startDate, $endDate, $projectId);
        $projectWorkload = $this->getProjectWorkload($startDate, $endDate, $userId);
        $delayedTasks = $this->getDelayedTasks($startDate, $endDate);

        return Inertia::render('Auditor/Reports/Index', [
            'data' => [
                'userWorkHours' => $userWorkHours,
                'projectWorkload' => $projectWorkload,
                'delayedTasks' => $delayedTasks,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'project_id' => $projectId,
                'user_id' => $userId,
            ],
            'projects' => Project::all(['id', 'project_name', 'project_code']),
            'users' => User::all(['id', 'full_name', 'username'])
        ]);
    }

    private function getUserWorkHours($startDate, $endDate, $projectId)
    {
        return User::select('id', 'full_name', 'username')
            ->withSum(['activityLogs as total_hours' => function($query) use ($startDate, $endDate, $projectId) {
                $query->whereBetween('activity_date', [$startDate, $endDate])
                      ->where('status', 'approved')
                      ->where('is_current_version', true);
                if ($projectId) {
                    $query->whereHas('task', fn($q) => $q->where('project_id', $projectId));
                }
            }], 'duration_hours')
            ->get();
    }

    private function getProjectWorkload($startDate, $endDate, $userId)
    {
        return Project::select('id', 'project_name', 'project_code')
            ->withSum(['activityLogs as total_hours' => function($query) use ($startDate, $endDate, $userId) {
                $query->whereBetween('activity_logs.activity_date', [$startDate, $endDate])
                      ->where('activity_logs.status', 'approved')
                      ->where('activity_logs.is_current_version', true);
                if ($userId) {
                    $query->where('activity_logs.user_id', $userId);
                }
            }], 'duration_hours')
            ->get();
    }

    private function getDelayedTasks($startDate, $endDate)
    {
        return Tasks::with(['project', 'assignedUsers'])
            ->where('status', 'done')
            ->whereHas('activityLogs', function($query) use ($startDate, $endDate) {
                $query->where('status', 'approved')
                      ->where('is_current_version', true)
                      ->whereBetween('activity_date', [$startDate, $endDate]);
            })
            ->get()
            ->map(function($task) {
                $lastLogDate = ActivityLog::where('task_id', $task->id)
                    ->where('status', 'approved')
                    ->where('is_current_version', true)
                    ->max('activity_date');
                
                $task->last_activity_date = $lastLogDate;
                $task->is_delayed = Carbon::parse($lastLogDate)->gt(Carbon::parse($task->end_date));
                return $task;
            })
            ->filter(fn($task) => $task->is_delayed)
            ->values();
    }

    public function export(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $projectId = $request->input('project_id');
        $userId = $request->input('user_id');

        $userWorkHours = $this->getUserWorkHours($startDate, $endDate, $projectId);

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=report_work_hours_" . now()->format('YmdHis') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($userWorkHours) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Full Name', 'Username', 'Total Hours']);

            foreach ($userWorkHours as $index => $user) {
                fputcsv($file, [
                    $index + 1,
                    $user->full_name,
                    $user->username,
                    number_format($user->total_hours, 2)
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
