<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ProductionRolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing permissions and roles
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        
        // Create comprehensive permission set
        $permissions = $this->createPermissions();
        
        // Create roles and assign permissions
        $this->createRoles($permissions);
        
        // Create or update existing admin users
        $this->createAdminUsers();
        
        $this->command->info('✅ Production role and permission system initialized');
    }

    private function createPermissions(): array
    {
        $permissions = [
            // System Management
            'users.manage' => 'Manage user accounts and assignments',
            'users.create' => 'Create new user accounts',
            'users.edit' => 'Edit user information',
            'users.delete' => 'Delete user accounts',
            'users.assign_roles' => 'Assign roles to users',
            
            'roles.manage' => 'Manage roles and permissions',
            'roles.create' => 'Create new roles',
            'roles.edit' => 'Edit role permissions',
            'roles.delete' => 'Delete roles',
            
            'settings.manage' => 'Manage system settings',
            'settings.school_info' => 'Edit school information',
            'settings.social_media' => 'Manage social media settings',
            'settings.system' => 'Manage system configuration',
            
            // Media Management
            'media.upload' => 'Upload media files',
            'media.edit' => 'Edit media information',
            'media.delete' => 'Delete media files',
            'media.manage_library' => 'Organize media library',
            
            // Content Management - News
            'news.create' => 'Create news articles',
            'news.edit' => 'Edit news articles',
            'news.publish' => 'Publish news articles',
            'news.delete' => 'Delete news articles',
            'news.view_unpublished' => 'View unpublished news',
            'news.manage_featured' => 'Manage featured news',
            
            // Content Management - Events
            'events.create' => 'Create events',
            'events.edit' => 'Edit events',
            'events.publish' => 'Publish events',
            'events.delete' => 'Delete events',
            'events.view_unpublished' => 'View unpublished events',
            
            // Content Management - Activities
            'activities.create' => 'Create activity categories',
            'activities.edit' => 'Edit activity categories',
            'activities.delete' => 'Delete activity categories',
            'activities.manage_moderators' => 'Assign activity moderators',
            'activities.view_all' => 'View all activities regardless of assignment',
            
            // Content Management - Galleries
            'galleries.create' => 'Create photo galleries',
            'galleries.edit' => 'Edit photo galleries',
            'galleries.publish' => 'Publish photo galleries',
            'galleries.delete' => 'Delete photo galleries',
            'galleries.view_unpublished' => 'View unpublished galleries',
            
            // Content Management - Downloads
            'downloads.create' => 'Create download items',
            'downloads.edit' => 'Edit download items',
            'downloads.publish' => 'Publish download items',
            'downloads.delete' => 'Delete download items',
            'downloads.hr.manage' => 'Manage HR category downloads',
            'downloads.administration.manage' => 'Manage administration downloads',
            'downloads.academic.manage' => 'Manage academic downloads',
            
            // Content Management - Pages
            'pages.create' => 'Create website pages',
            'pages.edit' => 'Edit website pages',
            'pages.publish' => 'Publish website pages',
            'pages.delete' => 'Delete website pages',
            'pages.manage_institutional' => 'Manage institutional pages (About, Mission, Vision)',
            
            // Content Management - Announcements
            'announcements.create' => 'Create announcements',
            'announcements.edit' => 'Edit announcements',
            'announcements.publish' => 'Publish announcements',
            'announcements.delete' => 'Delete announcements',
            
            // Special Content Permissions
            'own_content.edit' => 'Edit own created content',
            'own_content.delete' => 'Delete own created content',
            'content.approve_all' => 'Approve any content for publication',
            'content.view_analytics' => 'View content analytics and statistics',
            
            // Social Media Integration
            'social_media.post' => 'Trigger social media posts',
            'social_media.manage' => 'Manage social media integration settings',
            
            // Activity-Specific Base Permission
            'activity.moderate' => 'Base permission for activity moderation',
        ];

        // Create all permissions
        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(
                ['name' => $name],
                ['guard_name' => 'web']
            );
        }

        return array_keys($permissions);
    }

    private function createRoles(array $permissions): void
    {
        // Super Admin - Full system access
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->syncPermissions($permissions); // All permissions

        // Admin - User management and content approval
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'users.manage', 'users.create', 'users.edit', 'users.delete', 'users.assign_roles',
            'roles.manage', 'roles.create', 'roles.edit',
            'settings.manage', 'settings.school_info', 'settings.social_media', 'settings.system',
            'media.upload', 'media.edit', 'media.delete', 'media.manage_library',
            'content.approve_all', 'content.view_analytics',
            'social_media.post', 'social_media.manage',
            // Can create, edit and publish all content types
            'news.create', 'news.edit', 'news.publish', 'news.delete', 'news.view_unpublished', 'news.manage_featured',
            'events.create', 'events.edit', 'events.publish', 'events.delete', 'events.view_unpublished',
            'activities.create', 'activities.edit', 'activities.delete', 'activities.manage_moderators', 'activities.view_all',
            'galleries.create', 'galleries.edit', 'galleries.publish', 'galleries.delete', 'galleries.view_unpublished',
            'downloads.create', 'downloads.edit', 'downloads.publish', 'downloads.delete',
            'downloads.hr.manage', 'downloads.administration.manage', 'downloads.academic.manage',
            'pages.create', 'pages.edit', 'pages.publish', 'pages.delete', 'pages.manage_institutional',
            'announcements.create', 'announcements.edit', 'announcements.publish', 'announcements.delete',
        ]);

        // Editor - Content review and approval for specific types
        $editor = Role::firstOrCreate(['name' => 'editor']);
        $editor->syncPermissions([
            'media.upload', 'media.edit',
            'content.view_analytics',
            // Can create, edit and publish content
            'news.create', 'news.edit', 'news.publish', 'news.view_unpublished',
            'events.create', 'events.edit', 'events.publish', 'events.view_unpublished',
            'galleries.create', 'galleries.edit', 'galleries.publish', 'galleries.view_unpublished',
            'pages.create', 'pages.edit', 'pages.publish',
            'announcements.create', 'announcements.edit', 'announcements.publish',
            'downloads.create', 'downloads.edit', 'downloads.publish',
            'downloads.administration.manage', 'downloads.academic.manage',
            'social_media.post',
        ]);

        // Author - Content creation and editing own content
        $author = Role::firstOrCreate(['name' => 'author']);
        $author->syncPermissions([
            'media.upload',
            'own_content.edit', 'own_content.delete',
            // Can create content but needs approval to publish
            'news.create', 'events.create', 'galleries.create', 
            'pages.create', 'announcements.create', 'downloads.create',
        ]);

        // Moderator - Activity-specific management (base role)
        $moderator = Role::firstOrCreate(['name' => 'moderator']);
        $moderator->syncPermissions([
            'media.upload',
            'activity.moderate',
            'own_content.edit', 'own_content.delete',
        ]);

        $this->command->info('✅ Roles created: super_admin, admin, editor, author, moderator');
    }

    private function createAdminUsers(): void
    {
        // Update existing super admin user or create new one
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@school.mv'],
            [
                'name' => json_encode([
                    'dv' => 'ސުޕަރ އެޑްމިން',
                    'ar' => 'المدير العام',
                    'en' => 'Super Administrator',
                ]),
                'designation' => json_encode([
                    'dv' => 'ނިޒާމު މެނޭޖަރު',
                    'ar' => 'مدير النظام',
                    'en' => 'System Administrator',
                ]),
                'password' => Hash::make('SuperAdmin2025!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->syncRoles(['super_admin']);

        // Update existing editor user or create new one
        $editor = User::updateOrCreate(
            ['email' => 'editor@school.mv'],
            [
                'name' => json_encode([
                    'dv' => 'އެޑިޓަރު',
                    'ar' => 'المحرر',
                    'en' => 'Content Editor',
                ]),
                'designation' => json_encode([
                    'dv' => 'މީޑިއާ އެޑިޓަރު',
                    'ar' => 'محرر المحتوى',
                    'en' => 'Media Editor',
                ]),
                'password' => Hash::make('Editor2025!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $editor->syncRoles(['editor']);

        // Create a sample author user
        $author = User::updateOrCreate(
            ['email' => 'author@school.mv'],
            [
                'name' => json_encode([
                    'dv' => 'ލިޔުންތެރިޔާ',
                    'ar' => 'الكاتب',
                    'en' => 'Content Author',
                ]),
                'designation' => json_encode([
                    'dv' => 'މީޑިއާ ލިޔުންތެރިޔާ',
                    'ar' => 'كاتب المحتوى',
                    'en' => 'Content Writer',
                ]),
                'password' => Hash::make('Author2025!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $author->syncRoles(['author']);

        $this->command->info('✅ Admin users created/updated:');
        $this->command->info('   Super Admin: admin@school.mv / SuperAdmin2025!');
        $this->command->info('   Editor: editor@school.mv / Editor2025!');
        $this->command->info('   Author: author@school.mv / Author2025!');
    }
}