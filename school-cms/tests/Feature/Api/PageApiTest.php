<?php

use App\Models\Page;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the Pages API.

beforeEach(function () {
    // Seed the database with roles and permissions
    $this->seed('ProductionRolePermissionSeeder');
    // Seed the institutional pages like 'about-us'
    $this->seed('InstitutionalPagesSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
});

describe('Pages API: Public Endpoints (GET)', function () {
    test('can list all published pages', function () {
        // The seeder creates institutional pages. Let's add a general one.
        Page::factory()->published()->create(['content_type' => 'general', 'author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/pages');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [ '*' => ['id', 'slug', 'content_type', 'titles'] ],
                'meta' => ['pagination']
            ]);
    });

    test('can fetch a specific page by its slug', function () {
        $response = $this->getJson('/api/v1/pages/about-us');

        $response->assertStatus(200)
            ->assertJsonPath('data.slug', 'about-us');
    });

    test('returns 404 for a non-existent page slug', function () {
        $response = $this->getJson('/api/v1/pages/this-page-does-not-exist');

        $response->assertStatus(404);
    });

    test('can filter pages by content type', function () {
        // The seeder creates institutional pages. Let's add a general one.
        Page::factory()->published()->create(['content_type' => 'general', 'author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/pages?content_type=general');

        $response->assertStatus(200);
        foreach ($response->json('data') as $page) {
            expect($page['content_type'])->toBe('general');
        }
    });
});

describe('Pages API: Authenticated Endpoints (POST)', function () {
    test('unauthenticated user cannot create a page', function () {
        $pageData = Page::factory()->make()->toArray();
        $response = $this->postJson('/api/v1/pages', $pageData);

        $response->assertStatus(401);
    });

    test('user without permission cannot create a page', function () {
        Sanctum::actingAs($this->author);
        // Authors have 'pages.create' permission, so we need a user without it.
        $userWithoutPermission = User::factory()->create();
        Sanctum::actingAs($userWithoutPermission);

        $pageData = Page::factory()->make()->toArray();
        $response = $this->postJson('/api/v1/pages', $pageData);

        $response->assertStatus(403);
    });

    test('user with permission can create a general page', function () {
        Sanctum::actingAs($this->editor);

        $pageData = [
            'slug' => 'new-general-page',
            'content_type' => 'general',
            'titles' => ['dv' => 'ޖެނެރަލް ޕޭޖް', 'en' => 'General Page'],
            'contents' => ['dv' => 'މިއީ ޖެނެރަލް ޕޭޖެކެވެ.', 'en' => 'This is a general page.'],
            'status' => 'draft',
        ];

        $response = $this->postJson('/api/v1/pages', $pageData);

        $response->assertStatus(201)
            ->assertJsonPath('data.slug', 'new-general-page');
    });

    test('create page validates required fields', function () {
        Sanctum::actingAs($this->editor);

        $response = $this->postJson('/api/v1/pages', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug', 'content_type', 'titles', 'contents']);
    });

    test('create page validates unique slug', function () {
        Sanctum::actingAs($this->editor);
        $pageData = [
            'slug' => 'about-us', // This slug already exists from the seeder
            'content_type' => 'general',
            'titles' => ['dv' => 'Test', 'en' => 'Test'],
            'contents' => ['dv' => 'Test', 'en' => 'Test'],
        ];

        $response = $this->postJson('/api/v1/pages', $pageData);

        $response->assertStatus(422)->assertJsonValidationErrors('slug');
    });

    test('create page validates content_type enum', function () {
        Sanctum::actingAs($this->editor);
        $pageData = [
            'slug' => 'invalid-type-page',
            'content_type' => 'invalid-type', // This is not a valid enum value
            'titles' => ['dv' => 'Test', 'en' => 'Test'],
            'contents' => ['dv' => 'Test', 'en' => 'Test'],
        ];

        $response = $this->postJson('/api/v1/pages', $pageData);

        $response->assertStatus(422)->assertJsonValidationErrors('content_type');
    });
});

describe('Pages API: Authenticated Endpoints (PUT/DELETE)', function () {
    test('unauthenticated user cannot update a page', function () {
        $response = $this->putJson('/api/v1/pages/about-us', ['titles' => ['en' => 'New Title', 'dv' => 'New Title']]);
        $response->assertStatus(401);
    });

    test('user without special permission cannot update institutional page', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->putJson('/api/v1/pages/about-us', [
            'titles' => ['en' => 'Updated About Us', 'dv' => 'Updated About Us']
        ]);
        $response->assertStatus(403);
    });

    test('admin with permission can update institutional page', function () {
        // The 'admin' role has 'pages.manage_institutional' permission from the seeder
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $response = $this->putJson('/api/v1/pages/about-us', [
            'titles' => ['en' => 'Admin Updated Title', 'dv' => 'Admin Updated Title']
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.titles.en', 'Admin Updated Title');
    });

    test('editor can update a general page', function () {
        $page = Page::factory()->create(['content_type' => 'general', 'author_id' => $this->author->id]);
        Sanctum::actingAs($this->editor);

        $response = $this->putJson("/api/v1/pages/{$page->slug}", [
            'titles' => ['en' => 'Editor Updated Title', 'dv' => 'Editor Updated Title']
        ]);

        $response->assertStatus(200);
    });

    test('user cannot delete an institutional page without permission', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->deleteJson('/api/v1/pages/mission-vision');
        $response->assertStatus(403);
    });

    test('admin can delete an institutional page', function () {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $response = $this->deleteJson('/api/v1/pages/school-history');
        $response->assertStatus(204);
    });

    test('returns 404 when deleting a non-existent page', function () {
        Sanctum::actingAs($this->superAdmin);
        $response = $this->deleteJson('/api/v1/pages/non-existent-page');
        $response->assertStatus(404);
    });
});