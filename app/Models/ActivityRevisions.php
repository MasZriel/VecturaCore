<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ActivityRevisions extends Model
{
    use HasUuids;
    protected $table = 'activity_log_revisions';
    
    protected $fillable = [
        'activity_log_id',
        'user_id',
        'role_id',
        'action',
        'payload_before',
        'payload_after',
        'comment'
    ];

    protected $casts = [
        'payload_before' => 'array',
        'payload_after' => 'array',
    ];


    public function activityLog(){
        return $this->belongsTo(ActivityLog::class, 'activity_log_id');
    }
    
    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }


    public function role(){
        return $this->belongsTo(Roles::class, 'role_id');
    }

}
