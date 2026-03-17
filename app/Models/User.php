<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasUuids, SoftDeletes;




    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'full_name',
        'image',
        'email',
        'status',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }


    public function roles()
    {
        return $this->belongsToMany(Roles::class, 'users_roles', 'user_id', 'role_id')
            ->using(UserRole::class)
            ->withPivot('assigned_at', 'assigned_by', 'removed_at', 'removed_by', 'is_active')
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }

    public function activeRoles()
    {
        return $this->belongsToMany(Roles::class, 'users_roles', 'user_id', 'role_id')
            ->using(UserRole::class)
            ->withPivot('assigned_at', 'assigned_by', 'removed_at', 'removed_by', 'is_active')
            ->wherePivot('is_active', true)
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }

    public function hasRole($roleName)
    {
        return $this->activeRoles()->where('role_name', $roleName)->exists();
    }

    // Mengambil semua permissions dari roles yang dimiliki user

    public function permissions()
    {
        return Permissions::whereHas('roles', function ($roleQuery) {
            $roleQuery->whereHas('users', function ($usersQuery) {
                $usersQuery->where('users.id', $this->id)
                    ->where('is_active', true);
            });
        });
    }



    public function tasks()
    {
        return $this->belongsToMany(Tasks::class, 'task_assignments', 'user_id', 'task_id')
            ->using(TaskAssignments::class)
            ->withPivot(['assigned_by', 'assigned_at', 'started_at'])
            ->withTimestamps();
    }




    // Mengecheck apakah user memiliki permission tertentu

    public function hasPermissions($permissionName)
    {
        return $this->permissions()
            ->where('permission_name', $permissionName)
            ->exists();
    }

    // Mengecheck apakah user memiliki permission untuk resource dan juga action


    public function hasPermissionTo($resource, $action)
    {
        return $this->permissions()
            ->where('resource', $resource)
            ->where('action', $action)
            ->exists();
    }

    // Mengecheck apakah user memiliki salah satu permission dari daftar permission yang diberikan

    public function hasAnyPermission($permissionNames)
    {
        $permissionNames = is_array($permissionNames) ? $permissionNames : [$permissionNames];
        return $this->permissions()
            ->whereIn('permission_name', $permissionNames)
            ->exists();
    }



    // Mengecheck apakah user memiliki semua permission dari daftar permission yang diberikan
    public function hasAllPermissions($permissionNames)
    {
        $permissionNames = is_array($permissionNames) ? $permissionNames : [$permissionNames];
        return $this->permissions()
            ->whereIn('permission_name', $permissionNames)
            ->count() === count($permissionNames);
    }


    // Mengambil semua nama permission yang dimiliki user

    public function getPermissionsNames()
    {
        return $this->permissions()->pluck('permission_name');
    }


    //Mengelompokan permission berdasarkan resource

    public function getPermissionByResouce()
    {
        return $this->permissions()
            ->groupBy('resource')->mapWithKeys(function ($permission, $resource) {
                return [
                    $resource => $permission->pluck('action'),
                ];
            });
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
