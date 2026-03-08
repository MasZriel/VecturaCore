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
        'start_date',
        'end_date',
        'created_by'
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
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    public function dependencies()
    {
        return $this->belongsToMany(Tasks::class, 'task_dependensis', 'task_id', 'depends_on_task_id')
            ->using(TaskDependensi::class)
            ->withTimestamps();
    }


    protected static function booted()
    {
        static::creating(function ($task) {
            $lastTask = self::whereYear('created_at', date('Y'))
                ->orderBy('created_at', 'desc')
                ->first();

            $nextNumber = $lastTask ? intval(substr($lastTask->task_code, -3)) + 1 : 1;

            $task->task_code = 'TSK-' . date('Y') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT) . Str::random(1);
        });


        static::created(function ($task) {
            $project = $task->project;
            if ($project && $project->status === 'draft') {
                $project->update(['status' => 'active']);
            }
        });
    }
}
