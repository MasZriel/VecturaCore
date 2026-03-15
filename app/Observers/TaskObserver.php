<?php

namespace App\Observers;

use App\Models\Tasks;
use Illuminate\Support\Facades\App;

class TaskObserver
{
    public function created(Tasks $task): void
    {
        App::make('system_logger')->log(
            'create',
            'Task',
            $task->id,
            "Created new task: {$task->task_name} in project ID: {$task->project_id}",
            null,
            $task->toArray()
        );
    }

    public function updated(Tasks $task): void
    {
        // Jangan log jika hanya sinkronisasi timer otomatis (menghemat log)
        if ($task->isDirty(['remaining_seconds', 'timer_started_at']) && !$task->isDirty(['status', 'is_timer_running'])) {
            return;
        }

        App::make('system_logger')->log(
            'update',
            'Task',
            $task->id,
            "Updated task: {$task->task_name} (Status: {$task->status})",
            $task->getOriginal(),
            $task->getChanges()
        );
    }

    public function deleted(Tasks $task): void
    {
        App::make('system_logger')->log(
            'delete',
            'Task',
            $task->id,
            "Deleted task: {$task->task_name}",
            $task->toArray(),
            null
        );
    }
}
