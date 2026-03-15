<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Events\ActivityLogUpdated;
use App\Http\Controllers\ActivityRevisions as RevisionController;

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

    public function update(string $role, Request $request, ActivityLog $activityLog)
    {
        $user = auth()->user();
        $request->validate([
            'status' => 'required|in:approved,rejected,submitted',
            'rejection_note' => 'required_if:status,rejected|nullable|string|max:500'
        ]);

        // Proteksi: Auditor tidak boleh menyetujui log yang belum diverifikasi PM
        if ($user->hasRole('auditor') && !$user->hasRole('admin') && $activityLog->status === 'pending') {
            return redirect()->back()->with('error', 'This log must be verified by a Project Manager first.');
        }

        $newStatus = $request->status;
        $task = $activityLog->task;
        $message = '';

        // --- LOGIKA LEVEL 1: PROJECT MANAGER ---
        if ($user->hasRole('project_manager') && !$user->hasRole('admin')) {
            if ($newStatus === 'approved') {
                // Approve oleh PM -> Kirim ke Auditor
                $newStatus = 'submitted';
                $message = 'Log verified by PM and forwarded to Auditor.';
            } elseif ($newStatus === 'rejected') {
                // Reject oleh PM -> Kembali ke Staff (Status In Progress)
                $task->update([
                    'status' => 'in_progress',
                    'remaining_seconds' => 0 // Reset waktu agar staff harus menambah waktu (sesuai request)
                ]);
                $message = 'Log rejected by PM. Task returned to staff for revision.';
            }
        }

        // --- LOGIKA LEVEL 2: AUDITOR ---
        else if ($user->hasRole('auditor') && !$user->hasRole('admin')) {
            if ($newStatus === 'approved') {
                // Final Approve oleh Auditor -> Task Done
                $task->update(['status' => 'done']);
                $message = 'Log final approval completed. Task marked as DONE.';
            } elseif ($newStatus === 'rejected') {
                // Reject oleh Auditor -> Kembali ke PM (Status Activity Log kembali ke Pending)
                $newStatus = 'pending';
                $message = 'Log rejected by Auditor. Returned to Project Manager for review.';
            }
        }

        // --- LOGIKA ADMIN ---
        else if ($user->hasRole('admin')) {
            if ($newStatus === 'approved') {
                if ($activityLog->status === 'pending') {
                    $newStatus = 'submitted'; // Bertindak sebagai PM
                } else {
                    $task->update(['status' => 'done']); // Bertindak sebagai Auditor
                }
                $message = 'Log approved successfully.';
            } elseif ($newStatus === 'rejected') {
                if ($activityLog->status === 'submitted') {
                    $newStatus = 'pending'; // Kembali ke PM
                } else {
                    $task->update(['status' => 'in_progress']); // Kembali ke Staff
                }
                $message = 'Log rejected successfully.';
            }
        }

        // Gunakan fill() agar data terisi tapi belum disimpan (untuk menangkap perubahan di Revision Log)
        $activityLog->fill([
            'status' => $newStatus,
            'rejection_note' => $request->rejection_note ?? $activityLog->rejection_note
        ]);

        // Catat Log Revisi sebelum save() agar getOriginal() masih data lama
        RevisionController::log($activityLog, $request->status, $request->rejection_note);

        // Simpan perubahan
        $activityLog->save();

        event(new ActivityLogUpdated($activityLog, $message));

        return redirect()->back()->with('success', $message);
    }
}
