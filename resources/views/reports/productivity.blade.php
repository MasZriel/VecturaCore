<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #334155; line-height: 1.5; font-size: 12px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        .header h1 { color: #1e1b4b; margin: 0; font-size: 20px; text-transform: uppercase; }
        .header p { color: #64748b; margin: 5px 0 0; font-size: 10px; }
        
        .section-title { background: #f8fafc; padding: 8px 12px; border-left: 4px solid #4f46e5; font-weight: bold; margin: 20px 0 10px; color: #1e1b4b; font-size: 13px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #4f46e5; color: white; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        
        .badge { padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; }
        .badge-danger { background: #fff1f2; color: #e11d48; }
        
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 9px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 5px; }
        
        .summary-box { margin-bottom: 20px; }
        .summary-item { display: inline-block; width: 30%; background: #f1f5f9; padding: 10px; border-radius: 8px; margin-right: 10px; text-align: center; }
        .summary-item .label { font-size: 9px; color: #64748b; display: block; }
        .summary-item .value { font-size: 14px; font-weight: bold; color: #4f46e5; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Productivity & Analytics Report</h1>
        <p>Period: {{ $filters['start_date'] }} to {{ $filters['end_date'] }} | Generated: {{ now()->format('d M Y, H:i') }}</p>
    </div>

    <div class="summary-box">
        <div class="summary-item">
            <span class="label">Total Users</span>
            <span class="value">{{ count($data['userWorkHours']) }}</span>
        </div>
        <div class="summary-item">
            <span class="label">Projects Active</span>
            <span class="value">{{ count($data['projectWorkload']) }}</span>
        </div>
        <div class="summary-item">
            <span class="label">Total Hours</span>
            <span class="value">{{ $totalHoursFormatted }}</span>
        </div>
    </div>

    <div class="section-title">Working Hours per User</div>
    <table>
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="45%">Full Name</th>
                <th width="25%">Username</th>
                <th width="25%" class="text-right">Total Hours</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['userWorkHours'] as $index => $user)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="font-bold">{{ $user->full_name }}</td>
                <td>@ {{ $user->username }}</td>
                <td class="text-right">{{ $formatDuration($user->total_hours) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title" style="page-break-before: always;">Workload per Project</div>
    <table>
        <thead>
            <tr>
                <th width="50%">Project Name</th>
                <th width="20%">Code</th>
                <th width="30%" class="text-right">Logged Time</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['projectWorkload'] as $project)
            <tr>
                <td class="font-bold">{{ $project->project_name }}</td>
                <td><code>{{ $project->project_code }}</code></td>
                <td class="text-right">{{ $formatDuration($project->total_hours) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if(count($data['delayedTasks']) > 0)
    <div class="section-title" style="page-break-before: always;">Delayed Tasks (Task Compliance)</div>
    <table>
        <thead>
            <tr>
                <th width="40%">Task Name</th>
                <th width="20%">Deadline</th>
                <th width="20%">Completed</th>
                <th width="20%" class="text-right">Delay</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['delayedTasks'] as $task)
            <tr>
                <td class="font-bold">
                    {{ $task->task_name }}<br>
                    <small style="color: #64748b">{{ $task->project?->project_name }}</small>
                </td>
                <td>{{ $task->end_date }}</td>
                <td>{{ $task->last_activity_date }}</td>
                <td class="text-right">
                    <span class="badge badge-danger">
                        {{ \Carbon\Carbon::parse($task->last_activity_date)->diffInDays(\Carbon\Carbon::parse($task->end_date)) }} Days Late
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">
        System Audit Log Report - Confidential
    </div>
</body>
</html>
