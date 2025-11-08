<?php

use App\Models\Setting;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the Settings API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->editor = User::where('email', 'editor@school.mv')->first();

    // Create some test settings
    Setting::setTranslated('school', 'name', 'en', 'Arabiyya School');
    Setting::setTranslated('school', 'name', 'dv', 'العربية اسكول');
    Setting::setValue('contact', 'email', 'info@arabiyya.edu.mv');
});

describe('Settings API: Public Endpoints', function () {
    test('can list all settings', function () {
        $response = $this->getJson('/api/v1/settings');
        $response->assertStatus(200)
            ->assertJsonPath('data.school.name.en', 'Arabiyya School')
            ->assertJsonPath('data.contact.email', 'info@arabiyya.edu.mv');
    });

    test('can get a specific setting by key', function () {
        $response = $this->getJson('/api/v1/settings/school.name');
        $response->assertStatus(200)
            ->assertJsonPath('data.key', 'school.name')
            ->assertJsonPath('data.value.en', 'Arabiyya School');
    });

    test('respects language parameter for translatable settings', function () {
        $response = $this->getJson('/api/v1/settings/school.name?lang=dv');
        $response->assertStatus(200)
            ->assertJsonPath('data.value', 'العربية اسكول');
    });
});

describe('Settings API: Authenticated Actions', function () {
    test('user without permission cannot update settings', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->putJson('/api/v1/settings/contact.email', ['value' => 'new@test.com']);
        $response->assertStatus(403);
    });

    test('admin can create, update, and delete a setting', function () {
        Sanctum::actingAs($this->admin);

        // Create
        $createResponse = $this->postJson('/api/v1/settings', [
            'key' => 'school.motto',
            'value' => ['en' => 'New Motto', 'dv' => 'ފዲስ شعار']
        ]);
        $createResponse->assertStatus(201)->assertJsonPath('data.key', 'school.motto');

        // Update
        $updateResponse = $this->putJson('/api/v1/settings/school.motto', [
            'value' => ['en' => 'Updated Motto', 'dv' => 'ފዲስ شعار']
        ]);
        $updateResponse->assertStatus(200)->assertJsonPath('data.value.en', 'Updated Motto');

        // Delete
        $deleteResponse = $this->deleteJson('/api/v1/settings/school.motto');
        $deleteResponse->assertStatus(204);

        $this->assertDatabaseMissing('settings', ['key' => 'school.motto']);
    });

    test('validates key format and value presence', function () {
        Sanctum::actingAs($this->admin);

        // Invalid key format
        $this->postJson('/api/v1/settings', ['key' => 'invalidkey', 'value' => 'test'])
            ->assertStatus(422)->assertJsonValidationErrors('key');

        // Missing value
        $this->postJson('/api/v1/settings', ['key' => 'test.key'])
            ->assertStatus(422)->assertJsonValidationErrors('value');
    });
});