<?php

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

// Tests for the Media API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();

    // Fake the storage disk
    Storage::fake('public');
});

describe('Media API: File Uploads', function () {
    test('user with permission can upload a file', function () {
        Sanctum::actingAs($this->editor);

        $file = UploadedFile::fake()->image('photo.jpg');

        $response = $this->postJson('/api/v1/media/upload', [
            'file' => $file,
            'type' => 'image',
            'collection' => 'gallery',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.media_type', 'image')
            ->assertJsonPath('data.collection', 'gallery');
        
        // Assert the file was stored
        $media = Media::find($response->json('data.id'));
        Storage::disk('public')->assertExists($media->getPath());
    });

    test('user without permission cannot upload a file', function () {
        Sanctum::actingAs($this->regularUser);
        $file = UploadedFile::fake()->image('photo.jpg');

        $response = $this->postJson('/api/v1/media/upload', ['file' => $file]);
        $response->assertStatus(403);
    });

    test('upload validates file presence and type', function () {
        Sanctum::actingAs($this->editor);

        // Test no file
        $this->postJson('/api/v1/media/upload', [])->assertStatus(422)->assertJsonValidationErrors('file');

        // Test wrong file type (e.g., an executable)
        $badFile = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');
        $this->postJson('/api/v1/media/upload', ['file' => $badFile])->assertStatus(422)->assertJsonValidationErrors('file');
    });
});

describe('Media API: Library Management', function () {
    test('can list and filter media items', function () {
        Media::factory()->create(['collection_name' => 'gallery', 'mime_type' => 'image/jpeg']);
        Media::factory()->create(['collection_name' => 'downloads', 'mime_type' => 'application/pdf']);

        // No filter
        $this->getJson('/api/v1/media')->assertStatus(200)->assertJsonCount(2, 'data');

        // Filter by type (image)
        $this->getJson('/api/v1/media?type=image')->assertStatus(200)->assertJsonCount(1, 'data');

        // Filter by collection
        $this->getJson('/api/v1/media?collection=downloads')->assertStatus(200)->assertJsonCount(1, 'data');
    });

    test('can fetch a single media item by id', function () {
        $media = Media::factory()->create();
        $response = $this->getJson("/api/v1/media/{$media->id}");
        $response->assertStatus(200)->assertJsonPath('data.id', $media->id);
    });

    test('user with permission can update media metadata', function () {
        $media = Media::factory()->create();
        Sanctum::actingAs($this->editor);

        $updateData = [
            'meta' => [
                'alt_text' => 'New alt text',
                'description' => 'New description',
            ]
        ];

        $response = $this->putJson("/api/v1/media/{$media->id}", $updateData);
        $response->assertStatus(200)->assertJsonPath('data.meta.alt_text', 'New alt text');
    });

    test('user without permission cannot update media', function () {
        $media = Media::factory()->create();
        Sanctum::actingAs($this->regularUser);

        $response = $this->putJson("/api/v1/media/{$media->id}", []);
        $response->assertStatus(403);
    });

    test('user with permission can delete media', function () {
        $media = Media::factory()->create();
        Sanctum::actingAs($this->editor);

        // Assert file exists before deletion
        Storage::disk('public')->assertExists($media->getPath());

        $response = $this->deleteJson("/api/v1/media/{$media->id}");
        $response->assertStatus(204);

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->getPath());
    });
});