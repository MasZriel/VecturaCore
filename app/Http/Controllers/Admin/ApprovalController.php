<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserApprovalMail;
use App\Mail\UserRejectedMail;
use Illuminate\Support\Facades\Mail;
use App\Models\Roles;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function index()
    {
        $userPending = User::where('status', 'pending')->paginate(10);
        $roles = Roles::whereIn('role_name',  ['project_manager', 'auditor', 'staff'])->get();

        return Inertia::render('Admin/Management/Approval/Index', [
            'userPending' => $userPending,
            'roles' => $roles
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'roles' => 'sometimes|array',
            'roles.*' => 'exists:roles,id',
        ]);

        try {
            DB::transaction(function () use ($request, $user) {
                $user->update(['status' => 'active']);

                if ($request->filled('roles')) {
                    $user->roles()->detach();
                    foreach ($request->roles as $roleId) {
                        $user->roles()->attach($roleId, [
                            'assigned_at' => now(),
                            'assigned_by' => auth()->id(),
                            'is_active' => true
                        ]);
                    }
                    
                    $roleNames = \App\Models\Roles::whereIn('id', $request->roles)->pluck('role_name')->toArray();
                    \Illuminate\Support\Facades\App::make('system_logger')->log(
                        'approval',
                        'User',
                        $user->id,
                        "Approved user: {$user->full_name} and assigned roles: " . implode(', ', $roleNames),
                        ['status' => 'pending'],
                        ['status' => 'active', 'roles' => $roleNames]
                    );
                } else {
                     \Illuminate\Support\Facades\App::make('system_logger')->log(
                        'approval',
                        'User',
                        $user->id,
                        "Approved user: {$user->full_name}",
                        ['status' => 'pending'],
                        ['status' => 'active']
                    );
                }
            });

            Mail::to($user->email)->queue((new UserApprovalMail($user->fresh()))->onQueue('high'));

            return redirect()->route('admin.approval')->with('success', 'User approved. Email is being sent in background.');
        } catch (\Exception $e) {
            return redirect()->route('admin.approval')->with('error', 'Update failed: ' . $e->getMessage());
        }
    }

    public function reject(User $user)
    {
        try {
            $user->update(['status' => 'rejected']);

            \Illuminate\Support\Facades\App::make('system_logger')->log(
                'reject',
                'User',
                $user->id,
                "Rejected user registration: {$user->full_name}",
                ['status' => 'pending'],
                ['status' => 'rejected']
            );

            Mail::to($user->email)->queue((new UserRejectedMail($user->fresh()))->onQueue('high'));

            return redirect()->route('admin.approval')->with('error', 'User rejected. Email is being sent in background.');
        } catch (\Exception $e) {
            return redirect()->route('admin.approval')->with('error', 'Rejection failed: ' . $e->getMessage());
        }
    }
}
