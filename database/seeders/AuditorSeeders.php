<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Roles;
use App\Models\ActivityLog;
use App\Models\Permissions;

class AuditorSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Roles::firstOrCreate(['role_name' => 'auditor']);


        $manageActivityLog = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-log',
            'resource' => 'log',
            'action' => 'manage',
        ]);

        $manageActivityReport = Permissions::firstOrCreate([
            'permission_name' => 'manage-activity-log',
            'resource' => 'report',
            'action' => 'manage',
        ]);

        $readProject = Permissions::firstOrCreate([
            'permission_name' => 'projects-read',
            'resource' => 'projects',
            'action' => 'read'
        ]);


        $role->permissions()->syncWithoutDetaching([
            $manageActivityLog->id => ['granted_at' => now()],
            $manageActivityReport->id => ['granted_at' => now()],
            $readProject->id => ['granted_at' => now()],
        ]);

        $user = User::firstOrCreate([
            'email' => 'auditor@gmail.com',
        ], [
            'username' => 'auditor',
            'full_name' => 'auditor',
            'password' => bcrypt('21122007'),
        ]);

        $user->roles()->syncWithoutDetaching([
            $role->id => ['assigned_at' => now()],
        ]);

    }
}
