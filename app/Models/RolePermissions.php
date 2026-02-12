<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class RolePermissions extends Pivot
{
    use HasUuids;


    protected $table = 'role_permissions';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'role_id',
        'permissions_id',
        'granted_at',
    ];

}
