<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;

class LogAuthenticationActivity
{
    public function handle($event): void
    {
        $logger = App::make('system_logger');

        if ($event instanceof Login) {
            $logger->log(
                'login',
                'Auth',
                $event->user->id,
                "User logged in: {$event->user->full_name} (@{$event->user->username})",
                null,
                ['ip' => Request::ip()]
            );
        }

        if ($event instanceof Logout) {
            $logger->log(
                'logout',
                'Auth',
                $event->user?->id,
                "User logged out: " . ($event->user?->full_name ?? 'Unknown'),
                null,
                ['ip' => Request::ip()]
            );
        }

        if ($event instanceof Failed) {
            $logger->log(
                'login_failed',
                'Auth',
                null,
                "Failed login attempt for email/username: " . ($event->credentials['email'] ?? $event->credentials['username'] ?? 'unknown'),
                null,
                ['ip' => Request::ip(), 'user_agent' => Request::header('User-Agent')]
            );
        }
    }
}
