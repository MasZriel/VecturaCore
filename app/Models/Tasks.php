<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tasks extends Model
{
    use HasUuids;
    protected $fillable = [
        'project_id',
        'task_name',
        'task_code',
        'description',
        'priority',
        'status',
        'estimated_hours',
        'remaining_seconds',
        'is_timer_running',
        'timer_started_at',
        'timer_leader_id',
        'start_date',
        'end_date',
        'created_by'
    ];

    protected $appends = ['user_started_at', 'is_timer_leader', 'total_duration_hours'];

    public function getTotalDurationHoursAttribute()
    {
        return $this->activityLogs()->sum('duration_hours');
    }

    public function getUserStartedAtAttribute()
    {
        return $this->user_started_at ?? ($this->attributes['user_started_at'] ?? null);
    }

    public function getIsTimerLeaderAttribute()
    {
        return (bool)($this->attributes['is_timer_leader'] ?? false);
    }

    protected $casts = [
        'is_timer_running' => 'boolean',
        'timer_started_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'task_assignments', 'task_id', 'user_id')
            ->using(TaskAssignments::class)
            ->withPivot(['assigned_by', 'assigned_at', 'started_at'])
            ->withTimestamps();
    }

    public function dependencies()
    {
        return $this->belongsToMany(Tasks::class, 'task_dependensis', 'task_id', 'depends_on_task_id')
            ->using(TaskDependensi::class)
            ->withTimestamps();
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'task_id');
    }

    protected static function booted()
    {
        static::creating(function ($task) {
            $lastTask = self::whereYear('created_at', date('Y'))
                ->orderBy('created_at', 'desc')
                ->first();

            $nextNumber = $lastTask ? intval(substr($lastTask->task_code, -3)) + 1 : 1;

            $task->task_code = 'TSK-' . date('Y') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT) . Str::random(1);

            if (!$task->remaining_seconds) {
                $task->remaining_seconds = round(($task->estimated_hours ?? 0) * 3600);
            }

            // Force status if timer starts on creation
            if ($task->is_timer_running) {
                $task->status = 'in_progress';
            }
        });

        static::updating(function ($task) {
            // Jika jam estimasi diubah dan task belum dikerjakan (masih To Do), update sisa waktunya
            if ($task->isDirty('estimated_hours') && $task->status === 'to_do') {
                $task->remaining_seconds = round($task->estimated_hours * 3600);
            }

            // FORCE INTEGRITY: Jika timer sedang jalan, status HARUS in_progress.
            // Tidak boleh diganggu gugat oleh request apa pun.
            if ($task->is_timer_running && $task->status === 'to_do') {
                $task->status = 'in_progress';
            }

            // Jika sisa waktu sudah berkurang, jangan biarkan kembali ke "To Do"
            $totalEstimatedSeconds = round(($task->estimated_hours ?? 0) * 3600);
            if ($task->remaining_seconds < $totalEstimatedSeconds && $task->status === 'to_do') {
                $task->status = 'in_progress';
            }
        });


        static::created(function ($task) {
            $project = $task->project;
            if ($project && $project->status === 'draft') {
                $project->update(['status' => 'active']);
            }
        });
    }
}
