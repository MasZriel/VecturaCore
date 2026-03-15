<?php

namespace App\Events;

use App\Models\Tasks;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TaskTimerUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $taskId;
    public $remainingSeconds;
    public $status;
    public $updaterId;
    public $isTimerRunning;
    public $timerStartedAt;
    public $userStartedAt;
    public $leaderId;

    /**
     * @param Tasks       $task
     * @param string|null $updaterId     ID user yang memicu event
     * @param bool        $isTimerRunning
     * @param string|null $leaderIdOverride  Jika di-pass, gunakan ini sebagai leaderId
     *                                        tanpa query ulang ke DB. Berguna saat caller
     *                                        sudah tahu leader yang tepat (misal leaveTask).
     */
    public function __construct(
        Tasks $task,
        $updaterId = null,
        $isTimerRunning = false,
        $leaderIdOverride = null
    ) {
        $this->taskId = $task->id;

        // Kalkulasi sisa waktu real-time
        $remaining = $task->remaining_seconds;
        if ($task->is_timer_running && $task->timer_started_at) {
            $elapsed = $task->timer_started_at->diffInSeconds(now());
            $remaining = max(0, $remaining - $elapsed);
        }

        $this->remainingSeconds = (int) $remaining;
        $this->status           = $task->status;
        $this->updaterId        = $updaterId ? (string) $updaterId : null;
        $this->isTimerRunning   = (bool) $isTimerRunning;
        $this->timerStartedAt   = $task->timer_started_at
            ? $task->timer_started_at->toIso8601String()
            : null;

        // Ambil started_at milik updater dari pivot
        if ($updaterId) {
            $assignment = DB::table('task_assignments')
                ->where('task_id', (string) $task->id)
                ->where('user_id', (string) $updaterId)
                ->first();
            $this->userStartedAt = $assignment ? $assignment->started_at : null;
        }

        // Gunakan override jika diberikan, otherwise query dari DB
        if ($leaderIdOverride !== null) {
            // Caller sudah query dengan timing yang tepat — gunakan langsung
            $this->leaderId = $leaderIdOverride ? (string) $leaderIdOverride : null;
        } else {
            // Query leader dari DB: user dengan started_at paling awal
            $leader = DB::table('task_assignments')
                ->where('task_id', (string) $task->id)
                ->whereNotNull('started_at')
                ->orderBy('started_at', 'asc')
                ->first();
            $this->leaderId = $leader ? (string) $leader->user_id : null;
        }

        // Debug log — hapus setelah bug selesai
        Log::debug('[TaskTimerUpdated] task=' . $task->id
            . ' leaderId=' . ($this->leaderId ?? 'NULL')
            . ' updaterId=' . $this->updaterId
            . ' isRunning=' . ($isTimerRunning ? 'true' : 'false')
            . ($leaderIdOverride !== null ? ' [override]' : ' [db-query]'));
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('tasks')];
    }

    public function broadcastAs(): string
    {
        return 'TimerUpdated';
    }
}
