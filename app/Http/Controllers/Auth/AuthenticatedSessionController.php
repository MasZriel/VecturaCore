<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use App\Models\User;
use Inertia\Response;


class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = auth()->user();

        $redirect = [
            'admin' => 'admin.dashboard',
            'project_manager' => 'manager.dashboard',
            'auditor' => 'auditor.dashboard',
            'staff' => 'staff.dashboard',
        ];




        $roles = $user->roles()->pluck('role_name');

        foreach ($roles as $role) {
            if (isset($redirect[$role])) {
                return redirect()->intended(route($redirect[$role]));
            }
        }

        return back()->with('message', 'Akses Anda Di Tolak');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
