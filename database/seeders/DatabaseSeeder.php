<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Roles;
use App\Models\Permissions;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        $this->call([
            ProjectManagerSeeders::class,
            AuditorSeeders::class,
            StaffSeeders::class,
        ]);


    // Membuat roles admin
        $adminRole = Roles::firstOrCreate(['role_name' => 'admin']);

    // Membuat permissions admin
        $manageUsers = Permissions::firstOrCreate([
            'permission_name' => 'manage-users',
            'resource' => 'users',
            'action' => 'manage',
        ]);

        $manageProject = Permissions::firstOrCreate([
            'permission_name' => 'manage-project',
            'resource' => 'projects',
            'action' => 'manage'
        ]);

        $manageActivityLog = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-log',
            'resource' => 'log',
            'action' => 'manage'
        ]);

        $manageActivityReport = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-report',
            'resource' => 'report',
            'action' => 'manage'
        ]);

        $manageTasks = Permissions::firstOrCreate([
            'permission_name' => 'manage-tasks',
            'resource' => 'tasks',
            'action' => 'manage'
        ]);

        $manageRoles = Permissions::firstOrCreate([
            'permission_name' => 'manage-roles',
            'resource' => 'roles',
            'action' => 'manage',
        ]);

        $managePermissions = Permissions::firstOrCreate([
            'permission_name' => 'manage-permissions',
            'resource' => 'permissions',
            'action' => 'manage'
        ]);



        $manageApproval = Permissions::firstOrCreate([
            'permission_name' => 'manage-approval',
            'resource' => 'approval',
            'action' => 'manage',
        ]);


        $adminRole->permissions()->syncWithoutDetaching([
            $manageUsers->id =>['granted_at' => now()],
            $manageProject->id => ['granted_at' => now()],
            $manageRoles->id => ['granted_at' => now()],
            $managePermissions->id => ['granted_at' => now()],
            $manageApproval->id => ['granted_at' => now()],
            $manageTasks->id => ['granted_at' => now()],
            $manageActivityLog->id => ['granted_at' => now()],
            $manageActivityReport->id => ['granted_at' => now()],
        ]);


    // Membuat user admin
        $adminUser = User::firstOrCreate([
            'email' => 'adminganteng@gmail.com',
        ], [
            'username' => 'admin',
            'full_name' => 'Administrator',
            'password' => bcrypt('21122007'),
        ]);


        $adminUser->roles()->syncWithoutDetaching([$adminRole->id => ['assigned_at' => now()]]);


        $adminUser->update(['status' => 'active']);
    }
}
