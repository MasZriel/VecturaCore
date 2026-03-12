<?php

namespace App\Events;

use App\Models\Tasks;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $task;

    /**
     * Create a new event instance.
     */
    public function __construct(Tasks $task)
    {
        $this->task = $task->load(['project', 'createdBy', 'assignedUsers', 'dependencies']);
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
        return 'TaskCreated';
    }
}
