<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Roles extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'role_name',
        'description',
    ];


    public function users(){
        return $this->belongsToMany(User::class, 'users_roles', 'role_id', 'user_id')
                    ->using(UserRole::class)
                    ->withPivot('assigned_at', 'assigned_by', 'removed_at', 'removed_by', 'is_active')
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }


    public function permissions(){
        return $this->belongsToMany(Permissions::class, 'role_permissions', 'role_id', 'permissions_id')
                    ->using(RolePermissions::class)
                    ->withPivot('granted_at')
                    ->withTimestamps();
    }


}
