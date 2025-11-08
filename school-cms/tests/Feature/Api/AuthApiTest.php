<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for Authentication, /me endpoint, and other auth-related routes.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');
    $this->editor = User::where('email', 'editor@school.mv')->first();
});

describe('Authenticated User API (/me)', function () {
    test('unauthenticated user receives 401 from /me', function () {
        $response = $this->getJson('/api/v1/me');
        $response->assertStatus(401);
    });

    test('authenticated user can get their own details', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->getJson('/api/v1/me');
        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->editor->id)
            ->assertJsonStructure(['data' => ['id', 'email', 'roles', 'permissions']]);
    });

    test('authenticated user can update their own profile', function () {
        Sanctum::actingAs($this->editor);
        $updateData = [
            'name_en' => 'Updated Editor Name',
            'designation_en' => 'Senior Editor',
        ];
        $response = $this->putJson('/api/v1/me', $updateData);
        $response->assertStatus(200)
            ->assertJsonPath('data.name_en', 'Updated Editor Name')
            ->assertJsonPath('data.designation_en', 'Senior Editor');
    });

    test('user cannot update their own roles via /me endpoint', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->putJson('/api/v1/me', ['roles' => [1]]); // Attempt to assign super_admin role
        $response->assertStatus(200);
        $this->editor->refresh();
        expect($this->editor->hasRole('super_admin'))->toBeFalse();
    });
});

describe('Other Auth Routes', function () {
    test('csrf-cookie endpoint exists and sets cookie', function () {
        $response = $this->get('/sanctum/csrf-cookie');
        $response->assertStatus(204);
        $response->assertCookie(config('sanctum.csrf.cookie'));
    });

    test('google callback endpoint exists and validates token', function () {
        // This just tests that the endpoint exists and expects a token.
        // A full test would require mocking the Google client.
        $response = $this->postJson('/api/v1/auth/google/callback', []);
        $response->assertStatus(422)->assertJsonValidationErrors('token');
    });
});