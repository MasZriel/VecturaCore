<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
class ActivityLog extends Model
{
    use HasUuids,SoftDeletes;

    protected $fillable = [
        'user_id',
        // 'tasks_id',
        'activity_date',
        'description',
        'duration_hours',
        'status',
        'version',
        'is_current_version',
    ];


    public function user(){
        return $this->belongsTo(User::class);
    }
}
