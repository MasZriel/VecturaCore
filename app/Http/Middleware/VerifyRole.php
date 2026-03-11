<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

class VerifyRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->route('role');
        $user = $request->user();

        if ($role === 'admin' && !$user->hasRole('admin')) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        } else if ($role === 'manager' && !$user->hasRole('project_manager')) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        } else if ($role === 'auditor' && !$user->hasRole('auditor')) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        } else {
            if($role === 'staff' && !$user->hasRole('staff')){
                return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
            };
        };

        return $next($request);
    }
}
