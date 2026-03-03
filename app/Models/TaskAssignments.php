<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TaskAssignments extends Pivot
{
    use HasUuids;

    protected $table = 'task_assignments';

    public $incrementing =false;
    protected $keyType = 'string';


    protected $fillable = [
        'task_id',
        'user_id',
        'assigned_by',
        'assigned_at'
    ];



    
}
