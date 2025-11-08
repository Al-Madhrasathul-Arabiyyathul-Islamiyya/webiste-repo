<?php

use App\Models\Announcement;
use App\Models\Lookups\AnnouncementPriority;
use App\Models\Lookups\AnnouncementType;
use App\Models\Lookups\AudienceType;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the Announcements API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();
});

describe('Announcements API: Public Endpoints', function () {
    test('can list published and non-expired announcements', function () {
        Announcement::factory()->published()->create(['author_id' => $this->author->id]);
        Announcement::factory()->published()->expired()->create(['author_id' => $this->author->id]);
        Announcement::factory()->draft()->create(['author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/announcements');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    });

    test('pinned announcements appear first', function () {
        $normal = Announcement::factory()->published()->create(['created_at' => now()->subDay(), 'author_id' => $this->author->id]);
        $pinned = Announcement::factory()->published()->pinned()->create(['created_at' => now(), 'author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/announcements');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $pinned->id);
    });

    test('can filter by type', function () {
        $type = AnnouncementType::where('name', 'event')->first() ?? AnnouncementType::factory()->create(['name' => 'event']);
        Announcement::factory()->published()->create(['announcement_type_id' => $type->id, 'author_id' => $this->author->id]);
        Announcement::factory()->published()->create(['author_id' => $this->author->id]); // Decoy

        $response = $this->getJson('/api/v1/announcements?type=event');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    });

    test('can filter by priority', function () {
        $priority = AnnouncementPriority::where('name', 'high')->first() ?? AnnouncementPriority::factory()->create(['name' => 'high']);
        Announcement::factory()->published()->create(['announcement_priority_id' => $priority->id, 'author_id' => $this->author->id]);
        Announcement::factory()->published()->create(['author_id' => $this->author->id]); // Decoy

        $response = $this->getJson('/api/v1/announcements?priority=high');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    });

    test('can filter by audience', function () {
        $audience = AudienceType::where('name', 'students')->first() ?? AudienceType::factory()->create(['name' => 'students']);
        Announcement::factory()->published()->create(['audience_type_id' => $audience->id, 'author_id' => $this->author->id]);
        Announcement::factory()->published()->create(['author_id' => $this->author->id]); // Decoy

        $response = $this->getJson('/api/v1/announcements?audience=students');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    });

    test('can fetch a single announcement by slug', function () {
        $announcement = Announcement::factory()->published()->create(['slug' => 'test-announcement', 'author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/announcements/test-announcement');

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $announcement->id);
    });
});

describe('Announcements API: Authenticated Actions', function () {
    test('user with permission can create an announcement', function () {
        Sanctum::actingAs($this->editor);
        $announcementData = [
            'titles' => ['dv' => 'New Announcement', 'en' => 'New Announcement'],
            'contents' => ['dv' => 'Content', 'en' => 'Content'],
            'type' => 'general',
            'priority' => 'normal',
            'target_audience' => 'all',
            'status' => 'published',
            'expires_at' => now()->addWeek()->toIso8601String(),
        ];

        $response = $this->postJson('/api/v1/announcements', $announcementData);
        $response->assertStatus(201);
    });

    test('user without permission cannot create an announcement', function () {
        Sanctum::actingAs($this->regularUser);
        $response = $this->postJson('/api/v1/announcements', []);
        $response->assertStatus(403);
    });

    test('create announcement validates required fields and enums', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->postJson('/api/v1/announcements', [
            'titles' => ['dv' => 't', 'en' => 't'],
            'contents' => ['dv' => 'c', 'en' => 'c'],
            'type' => 'invalid',
            'priority' => 'invalid',
            'target_audience' => 'invalid',
            'expires_at' => now()->subDay()->toIso8601String(), // Past date
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['type', 'priority', 'target_audience', 'expires_at']);
    });

    test('author can update their own announcement', function () {
        $announcement = Announcement::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->author);

        $response = $this->putJson("/api/v1/announcements/{$announcement->id}", ['priority' => 'high']);
        $response->assertStatus(200)->assertJsonPath('data.priority', 'high');
    });

    test('author cannot update another user\'s announcement', function () {
        $announcement = Announcement::factory()->create(['author_id' => $this->editor->id]);
        Sanctum::actingAs($this->author);

        $response = $this->putJson("/api/v1/announcements/{$announcement->id}", ['priority' => 'high']);
        $response->assertStatus(403);
    });

    test('user with permission can pin and unpin an announcement', function () {
        $announcement = Announcement::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->editor);

        // Pin
        $pinResponse = $this->postJson("/api/v1/announcements/{$announcement->id}/pin");
        $pinResponse->assertStatus(200)->assertJsonPath('data.is_pinned', true);

        // Unpin
        $unpinResponse = $this->deleteJson("/api/v1/announcements/{$announcement->id}/pin");
        $unpinResponse->assertStatus(200)->assertJsonPath('data.is_pinned', false);
    });

    test('user without permission cannot delete an announcement', function () {
        $announcement = Announcement::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->regularUser);

        $response = $this->deleteJson("/api/v1/announcements/{$announcement->id}");
        $response->assertStatus(403);
    });
});