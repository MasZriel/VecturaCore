<?php

namespace App\Events;

use App\Models\SystemLog;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SystemLogCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $log;

    public function __construct(SystemLog $log)
    {
        // Load relasi user agar nama user muncul di frontend realtime
        $this->log = $log->load('user');
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('system-logs'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'log.created';
    }
}
