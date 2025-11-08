<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Create permissions
        $permissions = [
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'view_news',
            'create_news',
            'edit_news',
            'delete_news',
            'publish_news',
            'view_events',
            'create_events',
            'edit_events',
            'delete_events',
            'publish_events',
            'manage_media',
            'manage_settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $editorRole = Role::firstOrCreate(['name' => 'editor']);
        $authorRole = Role::firstOrCreate(['name' => 'author']);

        // Assign permissions to roles
        $superAdminRole->givePermissionTo($permissions);
        
        $editorRole->givePermissionTo([
            'view_news', 'create_news', 'edit_news', 'publish_news',
            'view_events', 'create_events', 'edit_events', 'publish_events',
            'manage_media',
        ]);

        $authorRole->givePermissionTo([
            'view_news', 'create_news', 'edit_news',
            'view_events', 'create_events', 'edit_events',
            'manage_media',
        ]);

        // Create super admin user
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@school.mv'],
            [
                'name' => [
                    'dv' => 'ސުޕަރ އެޑްމިން',
                    'ar' => 'المشرف العام',
                    'en' => 'Super Admin'
                ],
                'designation' => [
                    'dv' => 'ސިސްޓަމް މުވައްޒަފް',
                    'ar' => 'مسؤول النظام',
                    'en' => 'System Administrator'
                ],
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        $superAdmin->assignRole($superAdminRole);

        // Create editor user
        $editor = User::firstOrCreate(
            ['email' => 'editor@school.mv'],
            [
                'name' => [
                    'dv' => 'އެޑިޓަރ',
                    'ar' => 'المحرر',
                    'en' => 'Editor'
                ],
                'designation' => [
                    'dv' => 'ޚަބަރު އެޑިޓަރ',
                    'ar' => 'محرر الأخبار',
                    'en' => 'News Editor'
                ],
                'password' => Hash::make('editor123'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        $editor->assignRole($editorRole);

        $this->command->info('Admin users created successfully!');
        $this->command->info('Super Admin: admin@school.mv / admin123');
        $this->command->info('Editor: editor@school.mv / editor123');
    }
}