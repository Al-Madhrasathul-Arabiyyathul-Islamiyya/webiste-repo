<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed basic data needed for most tests
        $this->seedBasicTestData();
    }

    /**
     * Seed basic test data that most tests need.
     */
    protected function seedBasicTestData(): void
    {
        // Only seed if no users exist (avoid duplicate seeding)
        if (\App\Models\User::count() === 0) {
            $this->artisan('db:seed', ['--class' => 'SuperAdminSeeder']);
        }
    }

    /**
     * Create test users for common scenarios.
     */
    protected function createTestUsers(): object
    {
        // Create additional test users if they don't exist
        $admin = \App\Models\User::firstOrCreate(
            ['email' => 'admin2@school.mv'],
            [
                'name' => ['dv' => 'އެޑްމިން', 'en' => 'Admin User'],
                'designation' => ['dv' => 'އެޑްމިން', 'en' => 'Administrator'],
                'password' => \Illuminate\Support\Facades\Hash::make('Admin123!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        
        $author = \App\Models\User::firstOrCreate(
            ['email' => 'author@school.mv'],
            [
                'name' => ['dv' => 'ލިޔުންތެރި', 'en' => 'Content Author'],
                'designation' => ['dv' => 'ލިޔުންތެރި', 'en' => 'Author'],
                'password' => \Illuminate\Support\Facades\Hash::make('Author123!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Assign roles if they don't have them
        if (!\Spatie\Permission\Models\Role::where('name', 'admin')->exists()) {
            $adminRole = \Spatie\Permission\Models\Role::create(['name' => 'admin']);
            // Give admin role essential permissions
            $adminRole->givePermissionTo(['users.manage', 'users.create', 'users.edit', 'users.delete', 'users.assign_roles', 'roles.manage']);
        }
        if (!\Spatie\Permission\Models\Role::where('name', 'author')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'author']);
        }

        if (!$admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }
        if (!$author->hasRole('author')) {
            $author->assignRole('author');
        }

        return (object) [
            'superAdmin' => \App\Models\User::where('email', 'admin@school.mv')->first(),
            'admin' => $admin,
            'editor' => \App\Models\User::where('email', 'editor@school.mv')->first(),
            'author' => $author,
            'moderator' => \App\Models\User::where('email', 'editor@school.mv')->first(), // Use editor as moderator for now
        ];
    }

    /**
     * Setup full permission system for tests that need it.
     */
    protected function setupPermissionSystem(): void
    {
        $this->artisan('db:seed', ['--class' => 'ProductionRolePermissionSeeder']);
    }
}
