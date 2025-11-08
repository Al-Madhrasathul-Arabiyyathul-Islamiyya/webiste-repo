<?php

use App\Models\Download;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

// Tests for the Downloads API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();

    // Create a user specifically for managing downloads
    $this->downloadsManager = User::factory()->create();
    $this->downloadsManager->givePermissionTo([
        'downloads.create', 'downloads.edit', 'downloads.delete',
        'downloads.hr.manage', 'downloads.academic.manage',
        'media.upload' // Needed to create files to be downloaded
    ]);
});

describe('Downloads API: Public Endpoints', function () {
    test('can list published downloads', function () {
        Download::factory(3)->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson('/api/v1/downloads');
        $response->assertStatus(200)->assertJsonCount(3, 'data');
    });

    test('can filter downloads by category', function () {
        Download::factory()->published()->create(['category' => 'hr', 'author_id' => $this->author->id]);
        Download::factory()->published()->create(['category' => 'academic', 'author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/downloads?category=hr');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'hr');
    });

    test('can fetch a single download by id', function () {
        $download = Download::factory()->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson("/api/v1/downloads/{$download->id}");
        $response->assertStatus(200)->assertJsonPath('data.id', $download->id);
    });
});

describe('Downloads API: Authenticated Actions', function () {
    test('user with permission can create a download', function () {
        Sanctum::actingAs($this->downloadsManager);

        // 1. Create a media item first to simulate a pre-uploaded file
        $media = Media::factory()->create([
            'uploader_id' => $this->downloadsManager->id,
            'file_name' => 'test_document.pdf'
        ]);

        // 2. Create the download record using the media ID
        $downloadData = [
            'titles' => ['dv' => 'Test Download', 'en' => 'Test Download'],
            'descriptions' => ['dv' => 'Description', 'en' => 'Description'],
            'file_id' => $media->id,
            'category' => 'academic',
            'status' => 'published',
        ];

        $response = $this->postJson('/api/v1/downloads', $downloadData);

        $response->assertStatus(201)
            ->assertJsonPath('data.file_id', $media->id);
    });

    test('create download validates required fields', function () {
        Sanctum::actingAs($this->downloadsManager);
        $response = $this->postJson('/api/v1/downloads', []);
        $response->assertStatus(422)->assertJsonValidationErrors(['titles', 'file_id', 'category']);
    });

    test('user without permission cannot create a download', function () {
        Sanctum::actingAs($this->regularUser);
        $response = $this->postJson('/api/v1/downloads', []);
        $response->assertStatus(403);
    });

    test('downloads manager can update a download', function () {
        $download = Download::factory()->create(['author_id' => $this->author->id, 'category' => 'hr']);
        Sanctum::actingAs($this->downloadsManager);

        $response = $this->putJson("/api/v1/downloads/{$download->id}", ['category' => 'academic']);
        $response->assertStatus(200)->assertJsonPath('data.category', 'academic');
    });

    test('downloads manager can delete a download', function () {
        $download = Download::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->downloadsManager);

        $response = $this->deleteJson("/api/v1/downloads/{$download->id}");
        $response->assertStatus(204);
    });

    test('downloading a file increments its download count', function () {
        $download = Download::factory()->published()->create([
            'author_id' => $this->author->id,
            'download_count' => 5,
        ]);

        // This endpoint should trigger the download and tracking
        $this->get("/api/v1/downloads/{$download->id}/download");
        $this->get("/api/v1/downloads/{$download->id}/download");

        $download->refresh();

        expect($download->download_count)->toBe(7);
    });
});