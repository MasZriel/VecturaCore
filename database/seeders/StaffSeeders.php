<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Roles;
use App\Models\Permissions;
use Illuminate\Database\Seeder;

class StaffSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Roles::firstOrCreate(['role_name' => 'staff']);

        $readProjects = Permissions::firstOrCreate([
            'permission_name' => 'projects-read',
            'resource' => 'projects',
            'action' => 'read',
        ]);

        $manageTasks = Permissions::firstOrCreate([
            'permission_name' => 'tasks-manage',
            'resource' => 'tasks',
            'action' => 'manage',
        ]);

        $statusTasks = Permissions::firstOrCreate([
            'permission_name' => 'tasks-update-status',
            'resource' => 'tasks',
            'action' => 'update-status',
        ]);


        $role->permissions()->syncWithoutDetaching([
            $readProjects->id => ['granted_at' => now()],
            $manageTasks->id => ['granted_at' => now()],
            $statusTasks->id => ['granted_at' => now()],
        ]);

        $roleUser = User::firstOrCreate([
            'email' => 'staff@gmail.com',
        ], [
            'username' => 'staff',
            'full_name' => 'Staff User',
            'password' => bcrypt('21122007'),
        ]);

        $roleUser->roles()->syncWithoutDetaching([
            $role->id => ['assigned_at' => now()],
        ]);
    }
}
