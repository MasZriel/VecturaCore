<?php

namespace App\Events;

use App\Models\ActivityRevisions;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ActivityRevisionCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $revision;

    public function __construct(ActivityRevisions $revision)
    {
        // Load relationships to show user name and project details in frontend real-time
        $this->revision = $revision->load(['user', 'role', 'activityLog.task.project']);
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('activity-revisions'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'revision.created';
    }
}
