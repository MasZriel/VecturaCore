<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Roles;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Inertia\Inertia;

class UsersController extends Controller
{
    public function index(){

        if(!auth()->user()->hasPermissionTo('users', 'manage')) {
            abort(403, 'Unauthorized action.');
        }

        $users = User::with('roles')->paginate(10);
        // Validasi saat create user baru

        return Inertia::render('Admin/Management/Users/Index', [
            'users' => $users,
        ]);
    }

    public function create(){
        if(!auth()->user()->hasPermissionTo('users', 'create')){
            abort(403, 'Unauthorized action.');
        }

        $roles = Roles::all();

        return Inertia::render('Admin/Users/Create', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request){

        $valdasiData = $request->validate([
            'username' => 'required|string|max:100',
            'full_name' => 'required|string|max:100',
            'email' => 'required|string|lowercase|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|confirmed'
        ]);

        User::create($valdasiData);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');

    }
}
