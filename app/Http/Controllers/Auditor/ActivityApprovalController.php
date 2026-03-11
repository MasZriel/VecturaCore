<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityApprovalController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = ActivityLog::with(['user', 'task.project'])->where('is_current_version', true);

        // Jika PM, hanya lihat yang pending
        if ($user->hasRole('project_manager') && !$user->hasRole('admin')) {
            $query->where('status', 'pending');
        } 
        // Jika Auditor, hanya lihat yang sudah disetujui PM (submitted)
        else if ($user->hasRole('auditor') && !$user->hasRole('admin')) {
            $query->where('status', 'submitted');
        }
        // Jika Admin, lihat yang perlu tindakan (pending atau submitted)
        else if ($user->hasRole('admin')) {
            $query->whereIn('status', ['pending', 'submitted']);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(10);

        return Inertia::render('Auditor/Activity/Approval/Index', [
            'logs' => $logs
        ]);
    }

    public function update(Request $request, ActivityLog $activityLog)
    {
        $user = auth()->user();
        $request->validate([
            'status' => 'required|in:approved,rejected,submitted'
        ]);

        // Proteksi: Auditor tidak boleh menyetujui log yang belum diverifikasi PM
        if ($user->hasRole('auditor') && !$user->hasRole('admin') && $activityLog->status === 'pending') {
            return redirect()->back()->with('error', 'This log must be verified by a Project Manager first.');
        }

        // Logika Approval Berjenjang
        $newStatus = $request->status;

        // Jika PM memproses 'approved', sistem mengubahnya jadi 'submitted' (untuk diteruskan ke Auditor)
        if ($user->hasRole('project_manager') && $newStatus === 'approved') {
            $newStatus = 'submitted';
        }

        $activityLog->update([
            'status' => $newStatus
        ]);

        $message = $newStatus === 'submitted' 
            ? 'Log verified by PM and forwarded to Auditor.' 
            : ($newStatus === 'approved' ? 'Log final approval completed.' : 'Log has been rejected.');

        return redirect()->back()->with('success', $message);
    }
}
