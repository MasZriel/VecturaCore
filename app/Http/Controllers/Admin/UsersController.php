<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Roles;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Inertia\Inertia;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('role_name', 'admin');
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->roles, function ($query, $role) {
                $query->whereHas('roles', function ($queryRole) use ($role) {
                    $queryRole->where('role_name', $role);
                });
            })
            ->paginate(10)
            ->appends($request->query());

        return Inertia::render('Admin/Management/Users/Index', [
            'users'   => $users,
            'filters' => $request->only(['search', 'roles']),
        ]);
    }


    public function create(User $user)
    {
        $roles = Roles::whereIn('role_name', ['staff', 'project_manager', 'auditor'])->get();
        return Inertia::render('Admin/Management/Users/Create', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $validate = $request->validate([
            'username' => 'required|string|max:255',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'roles' => 'required|array|min:1'
        ]);

        $user = User::create([
            'username' => $validate['username'],
            'full_name' => $validate['full_name'],
            'email' => $validate['email'],
            'password' => bcrypt($validate['password']),
            'status' => 'active'
        ]);

        if (!empty($validate['roles'])) {
            $pivotData = [];

            foreach ($validate['roles'] as $roleId) {
                $pivotData[$roleId] = [
                    'assigned_at' => now(),
                    'assigned_by' => auth()->id(),
                    'is_active' => true,
                ];
            }
            $user->roles()->sync($pivotData);
        } else {
            $user->roles()->sync([]);
        }

        return redirect()->intended(route('admin.users.index'))->with('success', 'Users Create Successfully.');
    }

    public function edit(User $user)
    {
        $roles = Roles::whereIn('role_name', ['staff', 'project_manager', 'auditor'])->get();
        return Inertia::render('Admin/Management/Users/Edit', [
            'user' => $user->load('roles'),
            'roles' => $roles,
        ]);
    }


    public function update(User $user, Request $request)
    {
        $validate = $request->validate([
            'username' => 'sometimes|string|max:255',
            'full_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8|confirmed',
            'roles' => 'nullable|array'
        ]);

        $user->update([
            'username' => $validate['username'] ?? $user->username,
            'full_name' => $validate['full_name'] ?? $user->full_name,
            'email' => $validate['email'] ?? $user->email,
            'password' => !empty($validate['password']) ? bcrypt($validate['password']) : $user->password,
        ]);

        $pivotData = [];

        if (isset($validate['roles'])) {
            foreach ($validate['roles'] as $roleId) {
                $pivotData[$roleId] = [
                    'assigned_at' => now(),
                    'assigned_by' => auth()->id(),
                    'is_active'   => true,
                ];
            }
            $user->roles()->sync($pivotData);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function softDeletes(User $user)
    {
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Users');
    }
}
