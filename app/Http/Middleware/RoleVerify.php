<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RoleVerify
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $roles = $request->route('roles');
        $user = $request->user();

        if ($roles === 'admin' && !$user->hasRole('admin')) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        }else if($roles === 'manager' && !$user->hasRole('project_manager')){
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        }else if($roles === 'auditor' && !$user->hasRole('auditor')){
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        };

        return $next($request);
    }
}
