<?php

use App\Models\Activity;
use App\Models\RoleTemplate;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

// Tests for managing Roles, Permissions, and Role Templates.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->editor = User::where('email', 'editor@school.mv')->first();
});

describe('Role Templates API', function () {
    test('admin can list role templates', function () {
        Sanctum::actingAs($this->admin);
        $response = $this->getJson('/api/v1/role-templates');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    });

    test('super admin can create and delete a role template', function () {
        Sanctum::actingAs($this->superAdmin);
        $templateData = [
            'name' => 'custom_tester',
            'description' => 'A test role',
            'permissions' => ['news.create', 'news.edit'],
        ];

        $createResponse = $this->postJson('/api/v1/role-templates', $templateData);
        $createResponse->assertStatus(201);

        $templateId = $createResponse->json('data.id');
        $this->assertDatabaseHas('role_templates', ['id' => $templateId]);

        $deleteResponse = $this->deleteJson("/api/v1/role-templates/{$templateId}");
        $deleteResponse->assertStatus(204);
        $this->assertDatabaseMissing('role_templates', ['id' => $templateId]);
    });

    test('cannot delete a role template that is in use', function () {
        Sanctum::actingAs($this->superAdmin);
        $template = RoleTemplate::factory()->create();
        Role::create(['name' => 'role_from_template', 'template_id' => $template->id]);

        $response = $this->deleteJson("/api/v1/role-templates/{$template->id}");
        $response->assertStatus(422); // Or another appropriate error code
    });
});

describe('Global Roles API', function () {
    test('admin can list global roles', function () {
        Sanctum::actingAs($this->admin);
        $response = $this->getJson('/api/v1/roles');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    });

    test('super admin can create a global role', function () {
        Sanctum::actingAs($this->superAdmin);
        $roleData = [
            'name' => 'finance_manager',
            'permissions' => ['settings.manage', 'downloads.hr.manage']
        ];
        $response = $this->postJson('/api/v1/roles', $roleData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('roles', ['name' => 'finance_manager']);
    });

    test('cannot delete a core system role', function () {
        Sanctum::actingAs($this->superAdmin);
        $editorRole = Role::where('name', 'editor')->first();
        $response = $this->deleteJson("/api/v1/roles/{$editorRole->id}");
        $response->assertStatus(403); // Forbidden
    });
});

describe('Resource Role Assignment API', function () {
    test('admin can manage a user\'s resource role', function () {
        Sanctum::actingAs($this->admin);
        $activity = Activity::factory()->create();
        $user = User::factory()->create();

        // 1. Assign Role
        $assignResponse = $this->postJson("/api/v1/activities/{$activity->id}/roles/{$user->id}", [
            'role_type' => 'editor'
        ]);
        $assignResponse->assertStatus(201)->assertJsonPath('data.role_type', 'editor');
        expect($user->hasResourceRole('activity', $activity->id))->toBeTrue();

        // 2. List Assignments
        $listResponse = $this->getJson("/api/v1/activities/{$activity->id}/roles");
        $listResponse->assertStatus(200);
        $this->assertStringContainsString($user->email, $listResponse->getContent());

        // 3. Update Role
        $updateResponse = $this->putJson("/api/v1/activities/{$activity->id}/roles/{$user->id}", [
            'role_type' => 'moderator'
        ]);
        $updateResponse->assertStatus(200)->assertJsonPath('data.role_type', 'moderator');

        // 4. Remove Role
        $deleteResponse = $this->deleteJson("/api/v1/activities/{$activity->id}/roles/{$user->id}");
        $deleteResponse->assertStatus(204);
        expect($user->fresh()->hasResourceRole('activity', $activity->id))->toBeFalse();
    });
});