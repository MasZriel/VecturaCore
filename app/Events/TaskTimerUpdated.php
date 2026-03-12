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
    public $timerStartedAt; // Tambahan untuk akurasi

    /**
     * Create a new event instance.
     */
    public function __construct(Tasks $task, $updaterId = null, $isTimerRunning = false)
    {
        $this->taskId = $task->id;
        $this->remainingSeconds = $task->remaining_seconds;
        $this->status = $task->status;
        $this->updaterId = $updaterId;
        $this->isTimerRunning = $isTimerRunning;
        $this->timerStartedAt = $task->timer_started_at ? $task->timer_started_at->toIso8601String() : null;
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
