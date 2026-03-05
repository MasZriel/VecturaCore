<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TaskDependensi extends Pivot
{
    use HasUuids;

    protected $table = 'task_dependensis';

    protected $fillable = [
        'task_id',
        'depends_on_task_id'
    ];
}
