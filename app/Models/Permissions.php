<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permissions extends Model
{
    use HasUuids, SoftDeletes;


    protected $fillable = [
        'permission_name',
        'resource',
        'action',
        'description',
    ];

    public function roles(){
        return $this->belongsToMany(Roles::class, 'role_permissions', 'permissions_id', 'role_id')
                    ->using(RolePermissions::class)
                    ->withPivot('granted_at')
                    ->withTimestamps();
    }


}
