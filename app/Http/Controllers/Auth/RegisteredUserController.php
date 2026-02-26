<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Roles;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => 'required|string|max:100',
            'full_name' => 'required|string|max:100',
            'email' => 'required|string|lowercase|email|max:100|unique:'.User::class,
            'password' => ['required', 'confirmed', 'min:8', Rules\Password::defaults()],
        ], $this->messageError());


        $user = User::create([
            'username' => $request->username,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'status' => 'pending',
        ]);

        $staffRole = Roles::where('role_name', 'staff')->first();

        if($staffRole){
            $user->roles()->attach($staffRole->id, [
                'assigned_at' => now(),
                'assigned_by' => Auth::id(),
                'is_active' => true,
            ]);
        }

        event(new Registered($user));

        return redirect()->intended(route('login'))->with('success', 'Registration submitted. Please wait for admin approval.');

    }

    public function messageError(){
      return [
        'username.required' => 'Your username is required.',
        'full_name.required' => 'Your full name is required.',
        'email.required' => 'Your email is required.',
        'email.unique' => 'Your email has been registered.',
        'password.required' => 'Password is required.',
        'password.confirmed' => 'Password confirmation does not match.',
        'password.min' => 'Password must be at least 8 characters.',
        ];
    }

}
