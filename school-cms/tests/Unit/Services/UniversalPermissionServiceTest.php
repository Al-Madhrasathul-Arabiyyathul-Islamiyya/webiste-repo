<?php

use App\Models\User;
use App\Models\Activity;
use App\Models\Page;
use App\Models\RoleTemplate;
use App\Models\ResourceRole;
use App\Services\UniversalPermissionService;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

uses()->group('universal-permission-service');

beforeEach(function () {
    $this->service = app(UniversalPermissionService::class);
    
    // Create test users
    $this->user = User::factory()->create();
    $this->admin = User::factory()->create();
    
    // Create super admin role
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $this->admin->assignRole($superAdminRole);
});

test('can create role template', function () {
    $template = $this->service->createRoleTemplate(
        'activity_moderator',
        'Activity Moderator',
        ['activities.manage', 'activities.edit', 'activities.create'],
        'activity',
        'Can moderate activity content and manage posts'
    );

    expect($template)->toBeInstanceOf(RoleTemplate::class);
    expect($template->name)->toBe('activity_moderator');
    expect($template->category)->toBe('activity');
    expect($template->permissions)->toHaveCount(3);
});

test('can create resource permissions for activity', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    $permissions = $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');

    expect($permissions->count())->toBeGreaterThan(0);
    
    // Check if permissions were created with correct naming
    $expectedPermissions = [
        'activity.media-club.manage',
        'activity.media-club.edit', 
        'activity.media-club.create',
        'activity.media-club.view'
    ];

    // Debug: Print what permissions were actually created
    $actualPermissions = Permission::where('resource_type', 'activity')
        ->where('resource_id', $activity->id)
        ->pluck('name')
        ->toArray();

    foreach ($expectedPermissions as $expectedPermission) {
        expect(Permission::where('name', $expectedPermission)->exists())
            ->toBeTrue("Permission {$expectedPermission} was not created. Actual permissions: " . implode(', ', $actualPermissions));
    }
});

test('can create resource permissions for page', function () {
    $page = Page::factory()->institutional()->create([
        'slug' => 'about-us'
    ]);

    $permissions = $this->service->createResourcePermissions('page', $page->slug, 'About Us');

    expect($permissions->count())->toBeGreaterThan(0);
    
    // Check page-specific permissions
    $expectedPermissions = [
        'pages.about_us.edit',
        'pages.about_us.publish',
        'pages.about_us.view'
    ];

    foreach ($expectedPermissions as $expectedPermission) {
        expect(Permission::where('name', $expectedPermission)->exists())
            ->toBeTrue("Permission {$expectedPermission} was not created");
    }
});

test('can assign resource role to user', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Create permissions first
    $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');

    $resourceRole = $this->service->assignResourceRole(
        $this->user,
        'activity',
        $activity->id,
        'moderator',
        ['media_club.manage'],
        null
    );

    expect($resourceRole)->toBeInstanceOf(ResourceRole::class);
    expect($resourceRole->user_id)->toBe($this->user->id);
    expect($resourceRole->resource_type)->toBe('activity');
    expect($resourceRole->resource_id)->toBe($activity->id);
    expect($resourceRole->role_type)->toBe('moderator');
});

test('can check user resource permission', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Create permissions and assign role
    $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');
    $this->service->assignResourceRole(
        $this->user,
        'activity',
        $activity->id,
        'moderator',
        ['media_club.manage'],
        null
    );

    // Test permission checking
    $hasPermission = $this->service->userHasResourcePermission(
        $this->user,
        'activity',
        $activity->id,
        'manage'
    );

    expect($hasPermission)->toBeTrue();
});

test('super admin has all permissions', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Super admin should have permission without explicit assignment
    $hasPermission = $this->service->userHasResourcePermission(
        $this->admin,
        'activity',
        $activity->id,
        'manage'
    );

    expect($hasPermission)->toBeTrue();
});

test('can remove resource role', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Assign role
    $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');
    $this->service->assignResourceRole(
        $this->user,
        'activity',
        $activity->id,
        'moderator',
        ['media_club.manage'],
        null
    );

    // Verify role exists
    expect(ResourceRole::where('user_id', $this->user->id)
        ->where('resource_type', 'activity')
        ->where('resource_id', $activity->id)
        ->exists())->toBeTrue();

    // Remove role
    $removed = $this->service->removeResourceRole($this->user, 'activity', $activity->id);

    expect($removed)->toBeTrue();
    expect(ResourceRole::where('user_id', $this->user->id)
        ->where('resource_type', 'activity')
        ->where('resource_id', $activity->id)
        ->exists())->toBeFalse();
});

test('can get resource role assignments', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Create multiple role assignments
    $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');
    
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    
    $this->service->assignResourceRole($user1, 'activity', $activity->id, 'moderator');
    $this->service->assignResourceRole($user2, 'activity', $activity->id, 'editor');

    $assignments = $this->service->getResourceRoleAssignments('activity', $activity->id);

    expect($assignments)->toHaveCount(2);
    expect($assignments->where('user_id', $user1->id)->first()->role_type)->toBe('moderator');
    expect($assignments->where('user_id', $user2->id)->first()->role_type)->toBe('editor');
});

test('can create role from template', function () {
    // Create a role template
    $template = $this->service->createRoleTemplate(
        'activity_moderator_template',
        'Activity Moderator Template',
        ['activities.manage', 'activities.edit'],
        'activity'
    );

    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    $role = $this->service->createRoleFromTemplate($template, 'activity', $activity->id, 'Media Club');

    expect($role)->toBeInstanceOf(\Spatie\Permission\Models\Role::class);
    expect($role->name)->toBe('media_club_moderator');
    expect($role->template_id)->toBe($template->id);
    expect($role->resource_type)->toBe('activity');
    expect($role->resource_id)->toBe($activity->id);
});

test('can handle category based resources', function () {
    // Test creating permissions for a category-based resource (like news categories)
    $permissions = $this->service->createResourcePermissions('category', 'sports', 'Sports Category');

    expect($permissions->count())->toBeGreaterThan(0);
    
    // Check category-specific permissions
    $expectedPermissions = [
        'category.sports.manage',
        'category.sports.create',
        'category.sports.featured',
        'category.sports.view'
    ];

    foreach ($expectedPermissions as $expectedPermission) {
        expect(Permission::where('name', $expectedPermission)->exists())
            ->toBeTrue("Permission {$expectedPermission} was not created");
    }
});

test('can handle department based resources', function () {
    // Test creating permissions for department resources
    $permissions = $this->service->createResourcePermissions('department', 'hr', 'HR Department');

    expect($permissions->count())->toBeGreaterThan(0);
    
    // Check department-specific permissions
    $expectedPermissions = [
        'department.hr.lead',
        'department.hr.coordinate',
        'department.hr.report',
        'department.hr.view'
    ];

    foreach ($expectedPermissions as $expectedPermission) {
        expect(Permission::where('name', $expectedPermission)->exists())
            ->toBeTrue("Permission {$expectedPermission} was not created");
    }
});

test('permissions are cleaned up on resource deletion', function () {
    $activity = Activity::factory()->club()->create([
        'slug' => 'media-club'
    ]);

    // Create permissions and roles
    $this->service->createResourcePermissions('activity', $activity->id, 'Media Club');
    $this->service->assignResourceRole($this->user, 'activity', $activity->id, 'moderator');

    // Verify they exist
    expect(Permission::where('resource_type', 'activity')->where('resource_id', $activity->id)->exists())->toBeTrue();
    expect(ResourceRole::where('resource_type', 'activity')->where('resource_id', $activity->id)->exists())->toBeTrue();

    // Clean up permissions for deleted resource
    $this->service->cleanupResourcePermissions('activity', $activity->id);

    // Verify cleanup
    expect(Permission::where('resource_type', 'activity')->where('resource_id', $activity->id)->exists())->toBeFalse();
    expect(ResourceRole::where('resource_type', 'activity')->where('resource_id', $activity->id)->exists())->toBeFalse();
});