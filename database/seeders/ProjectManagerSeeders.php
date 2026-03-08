<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Roles;
use App\Models\Permissions;
use Illuminate\Database\Seeder;

class ProjectManagerSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Roles::firstOrCreate(['role_name' => 'project_manager']);

        $manageProjects = Permissions::firstOrCreate([
            'permission_name' => 'manage-projects',
            'resource' => 'projects',
            'action' => 'manage',
        ]);

        $manageTasks = Permissions::firstOrCreate([
            'permission_name' => 'manage-tasks',
            'resource' => 'tasks',
            'action' => 'manage',
        ]);

        $manageActivityLog = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-report',
            'resource' => 'report',
            'action' => 'manage',
        ]);

        $manageActivityReport = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-report',
            'resource' => 'log',
            'action' => 'manage',
        ]);

        $role->permissions()->syncWithoutDetaching([
            $manageProjects->id => ['granted_at' => now()],
            $manageTasks->id => ['granted_at' => now()],
            $manageActivityLog->id => ['granted_at' => now()],
            $manageActivityReport->id => ['granted_at' => now()],
        ]);


        $roleUser = User::firstOrCreate([
            'email' => 'manager@gmail.com',
        ], [
            'username' => 'manager',
            'full_name' => 'Project Manager',
            'password' => bcrypt('21122007'),

        ]);


        $roleUser->roles()->syncWithoutDetaching([$role->id => ['assigned_at' => now()]]);

        $roleUser->update(['status' => 'active']);

    }
}
