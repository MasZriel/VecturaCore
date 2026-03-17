<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);


        Gate::define('manage-approval', function(User $user){
            return $user->hasPermissionTo('approval', 'manage');
        });

        // Define untuk management user
        Gate::define('manage-users', function (User $user){
            return $user->hasPermissionTo('users', 'manage');
        });

        Gate::define('create-users', function (User $user){
            return $user->hasPermissionTo('users', 'create');
        });

        Gate::define('edit-users', function (User $user){
            return $user->hasPermissionTo('users', 'edit');
        });

        Gate::define('delete-users', function (User $user){
            return $user->hasPermissionTo('users', 'delete');
        });


        // Define untuk manage roles

        Gate::define('manage-roles', function (User $user){
            return $user->hasPermissionTo('roles', 'manage');
        });

        // Define untuk manage permissions

        Gate::define('manage-permissions', function (User $user){
            return $user->hasPermissionTo('permissions', 'manage');
        });

        // Define mengecheck name permission

        Gate::define('permission', function (User $user, $permissionNames){
            return $user->hasPermission($permissionNames);
        });

        // Define mengecheck resource dan action permission

        Gate::define('resource-action', function(User $user, $resource, $action){
            return $user->hasPermissionTo($resource, $action);
        });


        // Define untuk manage projects

        Gate::define('manage-projects', function(User $user){
            return $user->hasPermissionTo('projects', 'manage');
        });

        Gate::define('project-create', function(User $user){
            return $user->hasPermissionTo('projects', 'create');
        });


        Gate::define('project-edit', function(User $user){
            return $user->hasPermissionTo('projects', 'edit');
        });

        Gate::define('project-delete', function(User $user){
            return $user->hasPermissionTo('projects', 'delete');
        });



        //Define untuk manage tasks

        Gate::define('task-manage', function(User $user){
            return $user->hasPermissionTo('tasks', 'manage');
        });

        Gate::define('task-create', function(User $user){
            return $user->hasPermissionTo('tasks', 'create');
        });

        Gate::define('task-edit', function(User $user){
            return $user->hasPermissionTo('tasks', 'edit');
        });

        Gate::define('task-delete', function(User $user){
            return $user->hasPermissionTo('tasks', 'delete');
        });

        // Define untuk read only staff pada project

        Gate::define('projects-read', function(User $user){
            return $user->hasPermissionTo('projects', 'read');
        });

        // Define untuk manage tasks untuk staff

        Gate::define('task-manage-staff', function(User $user){
            return $user->hasPermissionTo('tasks', 'manage');
        });

        Gate::define('task-update-staff', function(User $user){
            return $user->hasPermissionTo('tasks', 'update');
        });

        Gate::define('task-update-status', function(User $user){
            return $user->hasPermissionTo('tasks', 'update-status');
        });


        Gate::define('access-project', function(User $user){
            return $user->hasPermissionTo('projects', 'manage') || $user->hasPermissionTo('projects', 'read');
        });


        Gate::define('manage-activity-report', function(User $user){
            return $user->hasPermissionTo('report', 'manage');
        });

        Gate::define('manage-activity-log', function(User $user){
            return $user->hasPermissionTo('log', 'manage');
        });

        // Global Helper for System Logging
        \Illuminate\Support\Facades\App::singleton('system_logger', function () {
            return new class {
                public function log($action, $resource, $resourceId, $description, $before = null, $after = null)
                {
                    // Pastikan kita log hanya jika ada user yang sedang login
                    // Atau gunakan ID sistem (null) jika dipicu oleh sistem
                    $data = [
                        'user_id' => auth()->id(),
                        'action' => $action,
                        'resource' => $resource,
                        'resource_id' => $resourceId,
                        'description' => $description,
                        'payload_before' => $before,
                        'payload_after' => $after,
                        'ip_address' => \Illuminate\Support\Facades\Request::ip(),
                        'user_agent' => \Illuminate\Support\Facades\Request::header('User-Agent')
                    ];

                    // Gunakan Job untuk performa (background process)
                    \App\Jobs\LogSystemActivity::dispatch($data);
                }
            };
        });

        // Register Observers (Lakukan SETELAH singleton logger terdaftar)
        \App\Models\User::observe(\App\Observers\UserObserver::class);
        \App\Models\Project::observe(\App\Observers\ProjectObserver::class);
        \App\Models\Tasks::observe(\App\Observers\TaskObserver::class);

        // Register Authentication Event Listeners
        \Illuminate\Support\Facades\Event::listen(
            [\Illuminate\Auth\Events\Login::class, \Illuminate\Auth\Events\Logout::class, \Illuminate\Auth\Events\Failed::class],
            \App\Listeners\LogAuthenticationActivity::class
        );
    }
}
