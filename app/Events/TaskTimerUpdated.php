<?php

namespace App\Events;

use App\Models\Tasks;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskTimerUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $taskId;
    public $remainingSeconds;
    public $status;
    public $updaterId;
    public $isTimerRunning;
    public $timerStartedAt; 
    public $userStartedAt; // Tambahan: status join user spesifik

    /**
     * Create a new event instance.
     */
    public function __construct(Tasks $task, $updaterId = null, $isTimerRunning = false)
    {
        $this->taskId = $task->id;
        
        // KALKULASI DI SERVER: Hitung sisa waktu real-time saat ini
        $remaining = $task->remaining_seconds;
        if ($task->is_timer_running && $task->timer_started_at) {
            $elapsed = $task->timer_started_at->diffInSeconds(now());
            $remaining = max(0, $remaining - $elapsed);
        }
        
        $this->remainingSeconds = (int)$remaining;
        $this->status = $task->status;
        $this->updaterId = $updaterId;
        $this->isTimerRunning = $isTimerRunning;
        $this->timerStartedAt = $task->timer_started_at ? $task->timer_started_at->toIso8601String() : null;

        // Ambil status join user spesifik dari pivot
        if ($updaterId) {
            $assignment = \Illuminate\Support\Facades\DB::table('task_assignments')
                ->where('task_id', $task->id)
                ->where('user_id', $updaterId)
                ->first();
            $this->userStartedAt = $assignment ? $assignment->started_at : null;
        }
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('tasks')];
    }

    /**
     * Nama event yang akan didengar di frontend
     */
    public function broadcastAs(): string
    {
        return 'TimerUpdated';
    }
}
