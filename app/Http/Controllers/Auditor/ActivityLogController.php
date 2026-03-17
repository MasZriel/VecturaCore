<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $resource = $request->input('resource');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $logs = SystemLog::query()
            ->with('user')
            ->when($search, function ($query, $search) {
                $query->where(function($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                      ->orWhere('action', 'like', "%{$search}%")
                      ->orWhere('resource', 'like', "%{$search}%")
                      ->orWhereHas('user', fn($sq) => $sq->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when($resource, function ($query, $resource) {
                $query->where('resource', $resource);
            })
            ->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Auditor/Activity/Log/Index', [
            'logs' => $logs,
            'filters' => $request->only(['search', 'resource', 'start_date', 'end_date']),
            'resources' => SystemLog::distinct()->pluck('resource')
        ]);
    }
}
