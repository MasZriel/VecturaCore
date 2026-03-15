<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Illuminate\Notifications\Action;

class Project extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'project_code',
        'project_name',
        'description',
        'status',
        'start_date',
        'end_date',
        'created_by',
    ];


    public function createdBy(){
        return $this->belongsTo(User::class, 'created_by');
    }


    public function tasks(){
        return $this->hasMany(Tasks::class, 'project_id');
    }

    public function activityLogs(){
        return $this->hasManyThrough(ActivityLog::class, Tasks::class, 'project_id', 'task_id');
    }


    protected static function boot()
    {
        parent::boot();

        static::creating(function ($project){
            $lastProject = Project::whereYear('created_at', date('Y'))->orderBy('created_at', 'desc')->first();

            $nextCode = $lastProject ? intval(substr($lastProject->project_code, -3)) + 1 : 1;

            $project->project_code = 'PRJ' . '-' . date('Y') . '-' . Str::random(1) . str_pad($nextCode, 3, '0', STR_PAD_LEFT);
        });
    }



}
