<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('projects', function ($user) {
    return $user->hasPermissionTo('projects', 'manage') || $user->hasPermissionTo('projects', 'read');
});

Broadcast::channel('tasks', function($user){
    return $user->hasPermissionTo('tasks', 'manage');
});
