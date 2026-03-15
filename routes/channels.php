<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('projects', function ($user) {
    return $user->hasPermissionTo('projects', 'manage') || $user->hasPermissionTo('projects', 'read');
});

Broadcast::channel('tasks', function($user){
    return $user->hasPermissionTo('tasks', 'manage') || $user->hasRole('auditor') || $user->hasRole('admin');
});

Broadcast::channel('approvals', function($user){
    return $user->hasRole('project_manager') || $user->hasRole('auditor') || $user->hasRole('admin') || $user->hasRole('staff');
});
