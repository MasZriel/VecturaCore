<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Roles;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\CssSelector\Node\FunctionNode;
use Inertia\Inertia;

class ApprovalController extends Controller
{
    public function index(){
        $userPending = User::where('status', 'pending')->paginate(10);


        $roles = Roles::whereIn('role_name',  [ 'project_manager', 'auditor','staff'])->get();


        return Inertia::render('Admin/Management/Approval/Index', [
            'userPending' => $userPending,
            'roles' => $roles
        ]);
    }


    public function update(Request $request, User $user){
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user->status = 'active';
        $user->save();

        foreach($request->roles as $roleId){
            $user->roles()->attach($roleId,[
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
                'is_active' => true
            ]);
        }

        return redirect()->route('admin.approval')->with('success', 'User approved successfully.');
    }
}
