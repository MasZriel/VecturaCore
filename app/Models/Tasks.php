<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Tasks extends Model
{
    use HasUuids;
    protected $fillable = [
        'project_id',
        'task_name',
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
        return $this->belongsToMany(Tasks::class, 'task_dependencies', 'task_id', 'depends_on_task_id')->withPivot('dependency_type')->withTimestamps();
    }


    protected static function booted()
    {
        static::created(function ($task){
            $project = $task->project;
            if($project && $project->status === 'draft'){
                $project->update(['status' => 'active']);
            }
        });
    }
}
