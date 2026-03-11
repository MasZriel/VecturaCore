<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
class ActivityLog extends Model
{
    use HasUuids,SoftDeletes;


    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'task_id',
        'activity_date',
        'description',
        'duration_hours',
        'status',
        'version',
        'is_current_version',
        'rejection_note',
    ];

    protected $casts = [
        'duration_hours' => 'float',
    ];


    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function task(){
        return $this->belongsTo(Tasks::class,'task_id');
    }

}
