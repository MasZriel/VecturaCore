<?php

namespace App\Http\Controllers;

use App\Models\SystemLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SystemLogController extends Controller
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
                $query->where('description', 'like', "%{$search}%")
                      ->orWhereHas('user', fn($q) => $q->where('full_name', 'like', "%{$search}%"));
            })
            ->when($resource, function ($query, $resource) {
                $query->where('resource', $resource);
            })
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Auditor/Activity/Log/Index', [
            'logs' => $logs,
            'filters' => $request->only(['search', 'resource', 'start_date', 'end_date']),
            'resources' => SystemLog::distinct()->pluck('resource')
        ]);
    }
}
