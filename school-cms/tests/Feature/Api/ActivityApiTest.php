<?php

use App\Models\Activity;
use App\Models\ActivityPost;
use App\Models\User;
use App\Services\UniversalPermissionService;
use Laravel\Sanctum\Sanctum;

// Tests for the Activities and Activity Posts API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();

    // Get the service from the container
    $this->permissionService = app(UniversalPermissionService::class);
});

describe('Activities API: Public Endpoints', function () {
    test('can list published activities', function () {
        Activity::factory(3)->published()->create();
        Activity::factory(2)->draft()->create();

        $response = $this->getJson('/api/v1/activities');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    });

    test('can filter activities by type', function () {
        Activity::factory()->published()->club()->create();
        Activity::factory()->published()->uniformBody()->create();

        $response = $this->getJson('/api/v1/activities?type=club');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'club');
    });

    test('can fetch a single published activity', function () {
        $activity = Activity::factory()->published()->create();

        $response = $this->getJson("/api/v1/activities/{$activity->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $activity->id);
    });

    test('returns 404 for non-existent activity', function () {
        $response = $this->getJson('/api/v1/activities/9999');
        $response->assertStatus(404);
    });
});

describe('Activities API: Activity Management (Admin)', function () {
    test('unauthenticated user cannot create an activity', function () {
        $response = $this->postJson('/api/v1/activities', []);
        $response->assertStatus(401);
    });

    test('user without permission cannot create an activity', function () {
        Sanctum::actingAs($this->editor);
        $activityData = Activity::factory()->make()->toArray();

        $response = $this->postJson('/api/v1/activities', $activityData);
        $response->assertStatus(403);
    });

    test('admin can create an activity', function () {
        Sanctum::actingAs($this->superAdmin);
        $activityData = [
            'type' => 'club',
            'titles' => ['dv' => 'ޓެސްޓް ކްލަބް', 'en' => 'Test Club'],
            'descriptions' => ['dv' => 'މިއީ ޓެސްޓް ކްލަބެކެވެ.', 'en' => 'This is a test club.'],
            'status' => 'published',
        ];

        $response = $this->postJson('/api/v1/activities', $activityData);
        $response->assertStatus(201)->assertJsonPath('data.type', 'club');
    });

    test('create activity validates required fields', function () {
        Sanctum::actingAs($this->superAdmin);
        $response = $this->postJson('/api/v1/activities', []);
        $response->assertStatus(422)->assertJsonValidationErrors(['type', 'titles', 'descriptions']);
    });

    test('admin can update an activity', function () {
        $activity = Activity::factory()->create();
        Sanctum::actingAs($this->superAdmin);

        $updateData = ['titles' => ['en' => 'Updated Activity Name', 'dv' => 'Updated Activity Name']];
        $response = $this->putJson("/api/v1/activities/{$activity->id}", $updateData);

        $response->assertStatus(200)->assertJsonPath('data.titles.en', 'Updated Activity Name');
    });

    test('admin can delete an activity', function () {
        $activity = Activity::factory()->create();
        Sanctum::actingAs($this->superAdmin);

        $response = $this->deleteJson("/api/v1/activities/{$activity->id}");
        $response->assertStatus(204);

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
    });
});

describe('Activities API: Activity Post Management', function () {
    beforeEach(function () {
        // Create a specific activity to test against
        $this->club = Activity::factory()->published()->club()->create(['slug' => 'media-club']);
        $this->otherClub = Activity::factory()->published()->club()->create(['slug' => 'art-club']);

        // Create users with specific roles for the media-club
        $this->clubModerator = User::factory()->create();
        $this->clubEditor = User::factory()->create();
        $this->clubAuthor = User::factory()->create();

        // Use the service to assign resource-specific roles
        $this->permissionService->assignResourceRole($this->clubModerator, 'activity', $this->club->id, 'moderator');
        $this->permissionService->assignResourceRole($this->clubEditor, 'activity', $this->club->id, 'editor');
        $this->permissionService->assignResourceRole($this->clubAuthor, 'activity', $this->club->id, 'author');
    });

    test('can list published posts for an activity', function () {
        ActivityPost::factory(3)->published()->create(['activity_id' => $this->club->id, 'author_id' => $this->clubAuthor->id]);
        $response = $this->getJson("/api/v1/activities/{$this->club->id}/posts");
        $response->assertStatus(200)->assertJsonCount(3, 'data');
    });

    test('user with author role can create a draft post in their activity', function () {
        Sanctum::actingAs($this->clubAuthor);
        $postData = ['titles' => ['dv' => 'New Draft', 'en' => 'New Draft'], 'contents' => ['dv' => 'Content', 'en' => 'Content'], 'status' => 'draft'];

        $response = $this->postJson("/api/v1/activities/{$this->club->id}/posts", $postData);
        $response->assertStatus(201)->assertJsonPath('data.status', 'draft');
    });

    test('author cannot create a post in an activity they are not assigned to', function () {
        Sanctum::actingAs($this->clubAuthor);
        $postData = ['titles' => ['dv' => 'New Draft', 'en' => 'New Draft'], 'contents' => ['dv' => 'Content', 'en' => 'Content']];

        $response = $this->postJson("/api/v1/activities/{$this->otherClub->id}/posts", $postData);
        $response->assertStatus(403);
    });

    test('author can update their own post', function () {
        $post = ActivityPost::factory()->create(['activity_id' => $this->club->id, 'author_id' => $this->clubAuthor->id]);
        Sanctum::actingAs($this->clubAuthor);

        $response = $this->putJson("/api/v1/activities/{$this->club->id}/posts/{$post->id}", ['titles' => ['en' => 'Updated Title', 'dv' => 'Updated Title']]);
        $response->assertStatus(200)->assertJsonPath('data.titles.en', 'Updated Title');
    });

    test('author cannot update another user\'s post', function () {
        $otherPost = ActivityPost::factory()->create(['activity_id' => $this->club->id, 'author_id' => $this->clubEditor->id]);
        Sanctum::actingAs($this->clubAuthor);

        $response = $this->putJson("/api/v1/activities/{$this->club->id}/posts/{$otherPost->id}", ['titles' => ['en' => 'Updated Title', 'dv' => 'Updated Title']]);
        $response->assertStatus(403);
    });

    test('editor can update any post in their activity', function () {
        $post = ActivityPost::factory()->create(['activity_id' => $this->club->id, 'author_id' => $this->clubAuthor->id]);
        Sanctum::actingAs($this->clubEditor);

        $response = $this->putJson("/api/v1/activities/{$this->club->id}/posts/{$post->id}", ['status' => 'published']);
        $response->assertStatus(200)->assertJsonPath('data.status', 'published');
    });

    test('moderator can delete any post in their activity', function () {
        $post = ActivityPost::factory()->create(['activity_id' => $this->club->id, 'author_id' => $this->clubAuthor->id]);
        Sanctum::actingAs($this->clubModerator);

        $response = $this->deleteJson("/api/v1/activities/{$this->club->id}/posts/{$post->id}");
        $response->assertStatus(204);
    });
});