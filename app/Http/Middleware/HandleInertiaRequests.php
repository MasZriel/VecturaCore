<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\User;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $currentUser = $request->user();
        $hasRoles = $currentUser && $currentUser->roles()->exists();
        
        if ($currentUser && $hasRoles) {
            $currentUser->role = $currentUser->activeRoles()->first()?->role_name;
        }

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $currentUser,
                'permissions' => $hasRoles ? [
                    'can_manage_users' => $currentUser->hasPermissionTo('users', 'manage'),
                    'can_create_users' => $currentUser->hasPermissionTo('users', 'create'),
                    'can_edit_users' => $currentUser->hasPermissionTo('users', 'edit'),
                    'can_delete_users' => $currentUser->hasPermissionTo('users', 'delete'),
                    'can_manage_roles' => $currentUser->hasPermissionTo('roles', 'manage'),
                    'can_manage_permissions' => $currentUser->hasPermissionTo('permissions', 'manage'),

                    'can_manage_projects' => $currentUser->hasPermissionTo('projects', 'manage'),
                    'can_create_projects' => $currentUser->hasPermissionTo('projects', 'create'),
                    'can_edit_projects' => $currentUser->hasPermissionTo('projects', 'edit'),
                    'can_delete_projects' => $currentUser->hasPermissionTo('projects', 'delete'),

                    'can_manage_tasks' => $currentUser->hasPermissionTo('tasks', 'manage'),
                    'can_create_tasks' => $currentUser->hasPermissionTo('tasks', 'create'),
                    'can_edit_tasks' => $currentUser->hasPermissionTo('tasks', 'edit'),
                    'can_delete_tasks' => $currentUser->hasPermissionTo('tasks', 'delete'),

                    'can_projects_read' => $currentUser->hasPermissionTo('projects', 'read'),
                    'can_tasks_manage_staff' => $currentUser->hasPermissionTo('tasks', 'manage'),
                    'can_tasks_update_staff' => $currentUser->hasPermissionTo('tasks', 'update-status'),

                    'can_manage_approval' => $currentUser->hasPermissionTo('approval', 'manage'),
                    'can_manage_activity_report' => $currentUser->hasPermissionTo('report', 'manage'),
                    'can_manage_activity_log' => $currentUser->hasPermissionTo('log', 'manage'),
                ] : [],
            ],

            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ]);
    }
}
