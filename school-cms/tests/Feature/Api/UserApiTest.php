<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

// Tests for user management endpoints (/users).

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->editor = User::where('email', 'editor@school.mv')->first();
});

describe('User API: Listing and Viewing', function () {
    test('admin can list users', function () {
        Sanctum::actingAs($this->admin);
        User::factory(5)->create();

        $response = $this->getJson('/api/v1/users');
        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    });

    test('user without permission cannot list users', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->getJson('/api/v1/users');
        $response->assertStatus(403);
    });

    test('can filter users by role', function () {
        Sanctum::actingAs($this->admin);
        User::factory(3)->create()->each(fn ($user) => $user->assignRole('author'));

        $response = $this->getJson('/api/v1/users?role=author');
        $response->assertStatus(200);
        expect($response->json('data'))->toHaveCount(3);
    });

    test('admin can fetch a specific user with roles and permissions', function () {
        Sanctum::actingAs($this->admin);
        $response = $this->getJson("/api/v1/users/{$this->editor->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->editor->id)
            ->assertJsonStructure(['data' => ['roles', 'permissions']]);
        
        expect($response->json('data.roles.0.name'))->toBe('editor');
    });
});

describe('User API: Management Actions', function () {
    test('admin can create a user and assign roles', function () {
        Sanctum::actingAs($this->admin);
        $authorRole = Role::where('name', 'author')->first();

        $userData = [
            'email' => 'new.user@school.mv',
            'name_en' => 'New User',
            'name_dv' => 'ފዲስ މެމްބަރު',
            'roles' => [$authorRole->id],
        ];

        $response = $this->postJson('/api/v1/users', $userData);
        $response->assertStatus(201)->assertJsonPath('data.email', 'new.user@school.mv');

        $newUser = User::where('email', 'new.user@school.mv')->first();
        expect($newUser->hasRole('author'))->toBeTrue();
    });

    test('create user validates required fields and unique email', function () {
        Sanctum::actingAs($this->admin);
        $response = $this->postJson('/api/v1/users', ['email' => $this->editor->email]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name_dv', 'roles', 'email']);
    });

    test('admin can update a user and sync roles', function () {
        Sanctum::actingAs($this->admin);
        $user = User::factory()->create();
        $user->assignRole('author');

        $editorRole = Role::where('name', 'editor')->first();

        $response = $this->putJson("/api/v1/users/{$user->id}", [
            'name_en' => 'Updated Name',
            'roles' => [$editorRole->id],
        ]);

        $response->assertStatus(200)->assertJsonPath('data.name_en', 'Updated Name');
        $user->refresh();
        expect($user->hasRole('editor'))->toBeTrue();
        expect($user->hasRole('author'))->toBeFalse();
    });

    test('admin can delete a user', function () {
        Sanctum::actingAs($this->admin);
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/v1/users/{$user->id}");
        $response->assertStatus(204);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    });

    test('cannot delete the primary super admin account', function () {
        Sanctum::actingAs($this->superAdmin);
        $response = $this->deleteJson("/api/v1/users/{$this->superAdmin->id}");
        $response->assertStatus(403); // Forbidden
    });
});

describe('User API: Current User (/me)', function () {
    test('authenticated user can fetch their own details', function () {
        // Create a token for the admin user
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id',
                    'name_dv',
                    'name_ar',
                    'name_en',
                    'designation_dv',
                    'designation_ar',
                    'designation_en',
                    'email',
                    'status',
                    'roles',
                    'permissions',
                    'google_id',
                ],
            ])
            ->assertJsonPath('data.id', $this->admin->id)
            ->assertJsonPath('data.email', $this->admin->email);
    })->group('user-me');

    test('unauthenticated user cannot fetch their own details', function () {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401); // Unauthorized
    });
})->group('user-me');