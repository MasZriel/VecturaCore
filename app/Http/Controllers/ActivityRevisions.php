<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ActivityRevisions as ActivityModel;
use App\Models\User;
use App\Models\Roles;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityRevisions extends Controller
{
    public function index(Request $request, ?ActivityLog $activityLog = null ){
        $query = ActivityModel::with(['user', 'role', 'activityLog.task.project'])->latest();
        
        if ($activityLog && $activityLog->exists) {
            $query->where('activity_log_id', $activityLog->id);
        }

        $revisions = $query->get();

        return Inertia::render('Auditor/Activity/Revisions/Index', [
            'revisions' => $revisions,
        ]);
    }

    public static function log(ActivityLog $activityLog, string $action, string $comment = null){
        $user = auth()->user();
        $roleName = request()->route('role');

        // Mapping role name from route to database role_name if necessary
        // In your middleware: project_manager is the DB name for 'manager' route
        if ($roleName === 'manager') {
            $roleName = 'project_manager';
        }

        $role = null;
        if ($roleName) {
            $role = $user->activeRoles()->where('role_name', $roleName)->first();
        }

        // Fallback to first active role if route role is invalid or not owned
        if (!$role) {
            $role = $user->activeRoles()->first();
        }

        $payload_before = $activityLog->getOriginal();
        $payload_after = $activityLog->getAttributes();
        
        return ActivityModel::create([
            'activity_log_id' => $activityLog->id,
            'user_id' => $user->id,
            'role_id' => $role?->id,
            'action' => $action,
            'payload_before' => $payload_before,
            'payload_after' => $payload_after,
            'comment' => $comment
        ]);

    }
}
