<?php

use App\Http\Controllers\ActivityRevisions;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Auditor\ActivityApprovalController;
use App\Http\Controllers\Auditor\ActivityController;
use App\Http\Controllers\Auditor\ActivityLogController;
use App\Http\Controllers\Auditor\AuditorController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Manager\ManagerController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Staff\ActivityLogsController;
use App\Http\Controllers\Staff\StaffController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\SystemLogController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');
});


Route::middleware(['auth', 'verified', 'can:manage-users'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');


    Route::get('/approval', [ApprovalController::class, 'index'])->name('admin.approval');
    Route::put('/approval/{user}', [ApprovalController::class, 'update'])->name('admin.approval.update');
    Route::post('/approval/{user}/reject', [ApprovalController::class, 'reject'])->name('admin.approval.reject');

    Route::prefix('users')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('admin.users.index');
        Route::get('/export', [UsersController::class, 'export'])->name('admin.users.export');
        Route::get('/create', [UsersController::class, 'create'])->name('admin.users.create');
        Route::get('/edit/{user}', [UsersController::class, 'edit'])->name('admin.users.edit');
        Route::put('/{user}', [UsersController::class, 'update'])->name('admin.users.update');
        Route::post('/', [UsersController::class, 'store'])->name('admin.users.store');
        Route::delete('/{user}', [UsersController::class, 'softDeletes'])->name('admin.users.destroy');
    });
});



Route::middleware(['auth'])->group(function () {
    Route::prefix('manager')->group(function () {
        Route::get('/dashboard', [ManagerController::class, 'index'])->name('manager.dashboard');
    });

    Route::prefix('{role}')->where(['role' => 'admin|manager|auditor|staff'])->middleware('verify.role')->group(function () {

        Route::middleware(['can:manage-projects'])->group(function () {
            Route::get('/project/create', [ProjectController::class, 'create'])->name('project.create');
            Route::post('/project', [ProjectController::class, 'store'])->name('project.store');
            Route::get('/project/edit/{project}', [ProjectController::class, 'edit'])->name('project.edit');
            Route::put('/project/{project}', [ProjectController::class, 'update'])->name('project.update');
            Route::delete('/project/{project}', [ProjectController::class, 'destroy'])->name('project.destroy');

            Route::get('/tasks/create', [TasksController::class, 'create'])->name('tasks.create');
            Route::get('/tasks/edit/{tasks}', [TasksController::class, 'edit'])->name('tasks.edit');
            Route::put('/tasks/{tasks}', [TasksController::class, 'update'])->name('tasks.update');
            Route::patch('/tasks/{tasks}/status', [TasksController::class, 'updateStatus'])->name('tasks.updateStatus');
            Route::post('/tasks', [TasksController::class, 'store'])->name('tasks.store');
            Route::post('/tasks/{tasks}/', [TasksController::class, 'addMember'])->name('tasks.addMember');
            Route::delete('/tasks/{tasks}', [TasksController::class, 'destroy'])->name('tasks.destroy');
            Route::delete('/tasks/{tasks}/remove-member', [TasksController::class, 'removeMember'])->name('tasks.removeMember');
        });

        Route::middleware(['can:access-project'])->group(function () {
            Route::get('/project', [ProjectController::class, 'index'])->name('project.index');
            Route::get('/project/{project}', [ProjectController::class, 'show'])->name('project.show');
            Route::get('/tasks', [TasksController::class, 'index'])->name('tasks.index');
            Route::get('/tasks/{tasks}', [TasksController::class, 'show'])->name('tasks.show');
            Route::patch('/tasks/{tasks}/update-time', [TasksController::class, 'updateTime'])->name('tasks.updateTime');
            Route::post('/tasks/{tasks}/complete', [TasksController::class, 'completeTask'])->name('tasks.completeTask');
            Route::post('/tasks/{tasks}/join', [TasksController::class, 'joinTask'])->name('tasks.joinTask');
            Route::post('/tasks/{tasks}/leave', [TasksController::class, 'leaveTask'])->name('tasks.leaveTask');

            // System Audit Logs
            Route::get('/system/logs', [SystemLogController::class, 'index'])->name('system.logs');
        });

    });
});

Route::middleware(['auth'])->group(function () {
    Route::prefix('auditor')->group(function () {
        Route::get('/dashboard', [AuditorController::class, 'index'])->name('auditor.dashboard');
    });

    Route::prefix('{role}')->where(['role' => 'admin|manager|auditor|staff'])->group(function () {

        Route::get('activity/logs', [ActivityLogsController::class, 'index'])->name('activityLogs.index');
        Route::post('activity/logs', [ActivityLogsController::class, 'store'])->name('activityLogs.store');
        Route::put('activity/logs/{activityLog}', [ActivityLogsController::class, 'update'])->name('activityLogs.update');

        Route::middleware(['can:manage-activity-report'])->group(function(){
            Route::get('activity/log', [ActivityLogController::class, 'index'])->name('activityLog.index');
            Route::get('/', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/export', [ReportController::class, 'export'])->name('reports.export');
            Route::get('/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
            Route::get('activity/approval', [ActivityApprovalController::class, 'index'])->name('activityApproval.index');
            Route::post('activity/approval/{activityLog}', [ActivityApprovalController::class, 'update'])->name('activityApproval.update');


            Route::get('revision/activity/{activityLog?}', [ActivityRevisions::class, 'index'])->name('revision.index');
        });
    });
});





Route::middleware(['auth', 'verified', 'can:projects-read', 'can:task-manage-staff'])->prefix('staff')->group(function () {
    Route::get('/dashboard', [StaffController::class, 'index'])->name('staff.dashboard');
});


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::get('/debug-pivot/{taskId}', function ($taskId) {
    $rows = \Illuminate\Support\Facades\DB::table('task_assignments')
        ->where('task_id', $taskId)
        ->get();

    $rowsString = \Illuminate\Support\Facades\DB::table('task_assignments')
        ->where('task_id', (string) $taskId)
        ->get();

    // Cek semua rows tanpa filter task_id
    $sample = \Illuminate\Support\Facades\DB::table('task_assignments')
        ->limit(5)
        ->get();

    return response()->json([
        'task_id_input'         => $taskId,
        'task_id_type'          => gettype($taskId),

        // Query dengan value asli
        'rows_raw'              => $rows,
        'rows_raw_count'        => $rows->count(),

        // Query dengan cast string
        'rows_string'           => $rowsString,
        'rows_string_count'     => $rowsString->count(),

        // Sample 5 rows dari tabel untuk lihat format task_id yang tersimpan
        'sample_rows'           => $sample,

        // Cek kolom apa saja yang ada
        'columns'               => \Illuminate\Support\Facades\Schema::getColumnListing('task_assignments'),
    ]);
})->middleware('auth');

require __DIR__ . '/auth.php';
