<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class TestUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Create granular content-specific roles
        $this->createGranularRoles();
        
        // Create test users with specific roles
        $this->createTestUsers();
        
        $this->command->info('✅ Test users and granular roles created successfully');
    }

    private function createGranularRoles(): void
    {
        // Content-specific roles
        $contentRoles = [
            'news_editor' => [
                'description' => 'Can create, edit and publish news articles only',
                'permissions' => ['news.create', 'news.edit', 'news.publish', 'media.upload']
            ],
            'events_manager' => [
                'description' => 'Full event management responsibilities',
                'permissions' => ['events.create', 'events.edit', 'events.publish', 'events.delete', 'media.upload']
            ],
            'gallery_coordinator' => [
                'description' => 'Manage photo galleries and media content',
                'permissions' => ['galleries.create', 'galleries.edit', 'galleries.publish', 'media.upload', 'media.manage_library']
            ],
            'downloads_admin' => [
                'description' => 'Manage all download categories',
                'permissions' => ['downloads.create', 'downloads.edit', 'downloads.publish', 'downloads.delete', 
                                'downloads.hr.manage', 'downloads.administration.manage', 'downloads.academic.manage']
            ],
        ];

        // Department-specific roles
        $departmentRoles = [
            'hr_coordinator' => [
                'description' => 'HR department content management',
                'permissions' => ['downloads.hr.manage', 'announcements.create', 'announcements.edit', 'media.upload']
            ],
            'academic_staff' => [
                'description' => 'Academic content and resources management',
                'permissions' => ['downloads.academic.manage', 'news.create', 'events.create', 'media.upload']
            ],
            'administrative_staff' => [
                'description' => 'Administrative content and institutional pages',
                'permissions' => ['downloads.administration.manage', 'pages.edit', 'announcements.create', 'media.upload']
            ],
        ];

        // Create all roles
        foreach (array_merge($contentRoles, $departmentRoles) as $roleName => $roleData) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            
            // Sync permissions (only if they exist)
            $existingPermissions = Permission::whereIn('name', $roleData['permissions'])->pluck('name')->toArray();
            $role->syncPermissions($existingPermissions);
            
            $this->command->info("✅ Created role: {$roleName} with " . count($existingPermissions) . " permissions");
        }
    }

    private function createTestUsers(): void
    {
        $testUsers = [
            [
                'email' => 'news.editor@school.mv',
                'name' => [
                    'en' => 'Sarah News Editor',
                    'dv' => 'ސާރާ ހަބަރު އެޑިޓަރު',
                    'ar' => 'سارة محررة الأخبار'
                ],
                'designation' => [
                    'en' => 'News Content Editor',
                    'dv' => 'ހަބަރު މީޑިއާ އެޑިޓަރު', 
                    'ar' => 'محررة محتوى الأخبار'
                ],
                'role' => 'news_editor'
            ],
            [
                'email' => 'events.manager@school.mv',
                'name' => [
                    'en' => 'Ahmed Events Manager',
                    'dv' => 'އަޙްމަދު އިވެންޓް މެނޭޖަރު',
                    'ar' => 'أحمد مدير الفعاليات'
                ],
                'designation' => [
                    'en' => 'School Events Manager',
                    'dv' => 'ސްކޫލް އިވެންޓް މެނޭޖަރު',
                    'ar' => 'مدير فعاليات المدرسة'
                ],
                'role' => 'events_manager'
            ],
            [
                'email' => 'gallery.coordinator@school.mv',
                'name' => [
                    'en' => 'Maria Gallery Coordinator',
                    'dv' => 'މާރިއާ ގެލެރީ ކޯޑިނޭޓަރު',
                    'ar' => 'ماريا منسقة المعرض'
                ],
                'designation' => [
                    'en' => 'Media Gallery Coordinator',
                    'dv' => 'މީޑިއާ ގެލެރީ ކޯޑިނޭޓަރު',
                    'ar' => 'منسقة معرض الوسائط'
                ],
                'role' => 'gallery_coordinator'
            ],
            [
                'email' => 'hr.coordinator@school.mv',
                'name' => [
                    'en' => 'Fatima HR Coordinator',
                    'dv' => 'ފާތިމާ އެޗްއާރް ކޯޑިނޭޓަރު',
                    'ar' => 'فاطمة منسقة الموارد البشرية'
                ],
                'designation' => [
                    'en' => 'Human Resources Coordinator',
                    'dv' => 'ހިއުމަން ރިސޯސަސް ކޯޑިނޭޓަރު',
                    'ar' => 'منسقة الموارد البشرية'
                ],
                'role' => 'hr_coordinator'
            ],
            [
                'email' => 'academic.staff@school.mv',
                'name' => [
                    'en' => 'Dr. Hassan Academic Staff',
                    'dv' => 'ޑޮކްޓަރު ޙަސަން އެކެޑެމިކް ސްޓާފް',
                    'ar' => 'د. حسن الموظف الأكاديمي'
                ],
                'designation' => [
                    'en' => 'Senior Academic Officer',
                    'dv' => 'ސީނިއަރ އެކެޑެމިކް އޮފިސަރު',
                    'ar' => 'ضابط أكاديمي أول'
                ],
                'role' => 'academic_staff'
            ],
            [
                'email' => 'admin.staff@school.mv',
                'name' => [
                    'en' => 'Aisha Administrative Staff',
                    'dv' => 'އާއިޝާ އިދާރީ ސްޓާފް',
                    'ar' => 'عائشة الموظفة الإدارية'
                ],
                'designation' => [
                    'en' => 'Administrative Officer',
                    'dv' => 'އިދާރީ އޮފިސަރު',
                    'ar' => 'ضابطة إدارية'
                ],
                'role' => 'administrative_staff'
            ],
        ];

        foreach ($testUsers as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => json_encode($userData['name']),
                    'designation' => json_encode($userData['designation']),
                    'password' => Hash::make('TestUser2025!'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            // Assign role if it exists
            if (Role::where('name', $userData['role'])->exists()) {
                $user->syncRoles([$userData['role']]);
                $this->command->info("✅ Created user: {$userData['email']} with role: {$userData['role']}");
            } else {
                $this->command->warn("⚠️ Role {$userData['role']} does not exist for user {$userData['email']}");
            }
        }
    }
}