<?php

namespace App\Http\Controllers;

use App\Models\SystemLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SystemLogController extends Controller
{
    /**
     * Resource yang BOLEH dilihat Project Manager.
     * 'User' dan 'Auth' sengaja tidak ada.
     */
    private const PM_ALLOWED_RESOURCES = ['Project', 'Task', 'ActivityLog'];

    public function index(Request $request)
    {
        // {role} diambil dari route prefix parameter, bukan method argument
        $search    = $request->input('search');
        $resource  = $request->input('resource');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $user      = auth()->user();

        // Gunakan roles() query — konsisten dengan UserObserver & seeder
        $isAdmin   = $user->roles()->where('role_name', 'admin')->exists();
        $isManager = $user->roles()->where('role_name', 'project_manager')->exists();

        // ------------------------------------------------------------------
        // 1. Base query
        // ------------------------------------------------------------------
        $query = SystemLog::query()->with('user');

        // ------------------------------------------------------------------
        // 2. HARD GATE untuk Project Manager
        //
        //    Menghasilkan SQL: WHERE resource IN ('Project','Task','ActivityLog')
        //    Resource 'User' dan 'Auth' TIDAK PERNAH keluar untuk PM.
        // ------------------------------------------------------------------
        if (! $isAdmin && $isManager) {
            $query->whereIn('resource', self::PM_ALLOWED_RESOURCES);
        }

        // ------------------------------------------------------------------
        // 3. Search — dibungkus where() closure agar AND/OR aman
        //    SQL: AND resource IN (...) AND (description LIKE ? OR ...)
        // ------------------------------------------------------------------
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('action',      'like', "%{$search}%")
                    ->orWhere('resource',    'like', "%{$search}%")
                    ->orWhereHas(
                        'user',
                        fn($sq) =>
                        $sq->where('full_name', 'like', "%{$search}%")
                    );
            });
        }

        // ------------------------------------------------------------------
        // 4. Filter resource dari UI — clamp untuk PM (cegah URL injection)
        // ------------------------------------------------------------------
        if ($resource) {
            if (! $isAdmin && $isManager) {
                $resource = in_array($resource, self::PM_ALLOWED_RESOURCES)
                    ? $resource
                    : null;
            }
            if ($resource) {
                $query->where('resource', $resource);
            }
        }

        // ------------------------------------------------------------------
        // 5. Filter tanggal & paginate
        // ------------------------------------------------------------------
        $logs = $query
            ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate,   fn($q) => $q->whereDate('created_at', '<=', $endDate))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // ------------------------------------------------------------------
        // 6. Dropdown resources — PM tidak mendapat 'User' / 'Auth'
        // ------------------------------------------------------------------
        $availableResources = SystemLog::query()
            ->when(
                ! $isAdmin && $isManager,
                fn($q) => $q->whereIn('resource', self::PM_ALLOWED_RESOURCES)
            )
            ->distinct()
            ->pluck('resource');

        return Inertia::render('Auditor/Activity/Log/Index', [
            'logs'      => $logs,
            'filters'   => $request->only(['search', 'resource', 'start_date', 'end_date']),
            'resources' => $availableResources,
        ]);
    }
}
