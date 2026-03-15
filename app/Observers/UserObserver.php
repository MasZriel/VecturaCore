<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\App;

class UserObserver
{
    public function created(User $user): void
    {
        App::make('system_logger')->log(
            'create',
            'User',
            $user->id,
            "Created new user: {$user->full_name} (@{$user->username})",
            null,
            $user->toArray()
        );
    }

    public function updated(User $user): void
    {
        // Jangan log jika hanya remember_token yang berubah
        if ($user->isDirty('remember_token')) return;

        App::make('system_logger')->log(
            'update',
            'User',
            $user->id,
            "Updated user: {$user->full_name}",
            $user->getOriginal(),
            $user->getChanges()
        );
    }

    public function deleted(User $user): void
    {
        App::make('system_logger')->log(
            'delete',
            'User',
            $user->id,
            "Deleted user: {$user->full_name}",
            $user->toArray(),
            null
        );
    }
}
