<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create basic permissions
        $permissions = [
            'users.manage',
            'users.create',
            'users.edit',
            'users.delete',
            'users.assign_roles',
            'roles.manage', 
            'roles.create',
            'roles.edit',
            'roles.delete',
            'settings.manage',
            'news.create',
            'news.edit', 
            'news.publish',
            'news.delete',
            'events.create',
            'events.edit',
            'events.publish', 
            'events.delete',
            'activities.create',
            'activities.edit',
            'activities.publish',
            'activities.delete',
            'activities.manage',
            'announcements.create',
            'announcements.edit',
            'announcements.publish',
            'announcements.delete',
            'announcements.manage',
            'galleries.create',
            'galleries.edit',
            'galleries.publish',
            'galleries.delete',
            'pages.create',
            'pages.edit',
            'pages.publish',
            'pages.delete',
            'downloads.create',
            'downloads.edit',
            'downloads.delete',
            'media.upload',
            'media.edit',
            'media.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create super_admin role
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdminRole->givePermissionTo(Permission::all());

        // Create editor role for secondary admin
        $editorRole = Role::firstOrCreate(['name' => 'editor']);
        $editorRole->givePermissionTo([
            'news.create', 'news.edit', 'news.publish', 'news.delete',
            'events.create', 'events.edit', 'events.publish', 'events.delete',
            'activities.create', 'activities.edit', 'activities.publish', 'activities.delete',
            'announcements.create', 'announcements.edit', 'announcements.publish', 'announcements.delete',
            'galleries.create', 'galleries.edit', 'galleries.publish', 'galleries.delete',
            'pages.create', 'pages.edit', 'pages.publish', 'pages.delete',
            'media.upload', 'media.edit', 'media.delete'
        ]);

        // Create moderator role for activity-specific management
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);
        $moderatorRole->givePermissionTo([
            'activities.create', 'activities.edit', 'activities.manage',
            'media.upload', 'media.edit'
        ]);

        // Create super admin users from environment variables
        $adminUsers = [];
        
        // Super Admin One
        if (env('SUPER_ADMIN_ONE')) {
            $superAdminOne = User::firstOrCreate(
                ['email' => env('SUPER_ADMIN_ONE')],
                [
                    'name' => [
                        'en' => env('SUPER_ADMIN_ONE_NAME_EN', 'Super Admin'),
                        'dv' => env('SUPER_ADMIN_ONE_NAME_DV', env('SUPER_ADMIN_ONE_NAME_EN', 'ސުޕަރ އެޑްމިން')),
                        'ar' => env('SUPER_ADMIN_ONE_NAME_AR', env('SUPER_ADMIN_ONE_NAME_EN', 'المدير العام')),
                    ],
                    'designation' => [
                        'en' => env('SUPER_ADMIN_ONE_DESIG_EN', 'System Administrator'),
                        'dv' => env('SUPER_ADMIN_ONE_DESIG_DV', env('SUPER_ADMIN_ONE_DESIG_EN', 'ނިޒާމް މެނޭޖަރ')),
                        'ar' => env('SUPER_ADMIN_ONE_DESIG_AR', env('SUPER_ADMIN_ONE_DESIG_EN', 'مدير النظام')),
                    ],
                    'password' => null, // OAuth-only user
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $superAdminOne->assignRole('super_admin');
            $adminUsers[] = env('SUPER_ADMIN_ONE');
        }

        // Super Admin Two (optional)
        if (env('SUPER_ADMIN_TWO')) {
            $superAdminTwo = User::firstOrCreate(
                ['email' => env('SUPER_ADMIN_TWO')],
                [
                    'name' => [
                        'en' => env('SUPER_ADMIN_TWO_NAME_EN', 'Super Admin Two'),
                        'dv' => env('SUPER_ADMIN_TWO_NAME_DV', env('SUPER_ADMIN_TWO_NAME_EN', 'ސުޕަރ އެޑްމިން ދެ')),
                        'ar' => env('SUPER_ADMIN_TWO_NAME_AR', env('SUPER_ADMIN_TWO_NAME_EN', 'المدير العام الثاني')),
                    ],
                    'designation' => [
                        'en' => env('SUPER_ADMIN_TWO_DESIG_EN', 'System Administrator'),
                        'dv' => env('SUPER_ADMIN_TWO_DESIG_DV', env('SUPER_ADMIN_TWO_DESIG_EN', 'ނިޒާމް މެނޭޖަރ')),
                        'ar' => env('SUPER_ADMIN_TWO_DESIG_AR', env('SUPER_ADMIN_TWO_DESIG_EN', 'مدير النظام')),
                    ],
                    'password' => null, // OAuth-only user
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $superAdminTwo->assignRole('super_admin');
            $adminUsers[] = env('SUPER_ADMIN_TWO');
        }

        // Output results
        foreach ($adminUsers as $email) {
            $this->command->info("✅ Super Admin created: {$email}");
        }
        
        if (empty($adminUsers)) {
            $this->command->warn('⚠️  No super admin users configured in environment variables!');
            $this->command->warn('   Please set SUPER_ADMIN_ONE and related variables in .env');
        }
        
        $this->command->info('✅ Roles and permissions configured');
    }
}