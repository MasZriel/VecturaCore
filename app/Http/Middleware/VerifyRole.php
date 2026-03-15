<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

class VerifyRole
{
    protected $roleMap = [
        'admin'   => 'admin',
        'manager' => 'project_manager',
        'auditor' => 'auditor',
        'staff'   => 'staff',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->route('role');
        $user = $request->user();

        if (!isset($this->roleMap[$role])) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        }

        // Cek apakah user punya role yang sesuai
        if (!$user->hasRole($this->roleMap[$role])) {
            return Inertia::render('ErrorPage', ['status' => 403])
                ->toResponse($request)
                ->setStatusCode(403);
        }

        return $next($request);
    }
}