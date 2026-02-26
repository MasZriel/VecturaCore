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

    public function activityLogs(){
        return $this->hasMany(ActivityLog::class);
    }

    protected static function boot()
    {
        static::creating(function ($project){
            $project->project_code = 'PJ' . date('Ymd') . Str::random(5);
        });

        return parent::boot();
    }

    public function delete(){
        if($this->activityLogs()->exists()){
            throw new \Exception('Project cannot be deleted because it has activity logs.');
        }
        return parent::delete();
    }

}
