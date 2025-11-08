<?php

use App\Models\Gallery;
use App\Models\Media;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the Galleries API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();
});

describe('Galleries API: Public Endpoints', function () {
    test('can list published galleries', function () {
        Gallery::factory(3)->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson('/api/v1/galleries');
        $response->assertStatus(200)->assertJsonCount(3, 'data');
    });

    test('list response includes image count and cover image url', function () {
        $gallery = Gallery::factory()->published()->create(['author_id' => $this->author->id]);
        $media = Media::factory()->create(['uploader_id' => $this->author->id]);
        $gallery->media()->attach($media);

        $response = $this->getJson('/api/v1/galleries');
        $response->assertStatus(200)
            ->assertJsonPath('data.0.image_count', 1)
            ->assertJsonPath('data.0.cover_image_url', $media->getUrl());
    });

    test('can fetch a single published gallery by slug', function () {
        $gallery = Gallery::factory()->published()->create(['slug' => 'test-gallery', 'author_id' => $this->author->id]);
        $media = Media::factory(3)->create(['uploader_id' => $this->author->id]);
        $gallery->media()->attach($media->pluck('id'));

        $response = $this->getJson("/api/v1/galleries/{$gallery->slug}");
        $response->assertStatus(200)
            ->assertJsonPath('data.slug', 'test-gallery')
            ->assertJsonCount(3, 'data.media');
    });
});

describe('Galleries API: Authenticated Actions', function () {
    test('user with permission can create a gallery with media', function () {
        Sanctum::actingAs($this->editor);
        $media = Media::factory(3)->create(['uploader_id' => $this->editor->id]);

        $galleryData = [
            'titles' => ['dv' => 'New Gallery', 'en' => 'New Gallery'],
            'descriptions' => ['dv' => 'Description', 'en' => 'Description'],
            'slug' => 'new-gallery',
            'category' => 'events',
            'status' => 'published',
            'media' => $media->pluck('id')->toArray(),
        ];

        $response = $this->postJson('/api/v1/galleries', $galleryData);
        $response->assertStatus(201)->assertJsonCount(3, 'data.media');
    });

    test('user without permission cannot create a gallery', function () {
        Sanctum::actingAs($this->regularUser);
        $response = $this->postJson('/api/v1/galleries', []);
        $response->assertStatus(403);
    });

    test('can add, remove, and reorder media via update', function () {
        Sanctum::actingAs($this->editor);
        $gallery = Gallery::factory()->published()->create(['author_id' => $this->editor->id]);
        $media1 = Media::factory()->create();
        $media2 = Media::factory()->create();
        $media3 = Media::factory()->create();
        $gallery->media()->attach([$media1->id, $media2->id]);

        // Test Add (media3) and Reorder
        $responseAdd = $this->putJson("/api/v1/galleries/{$gallery->id}", [
            'media' => [$media2->id, $media3->id, $media1->id]
        ]);
        $responseAdd->assertStatus(200)->assertJsonCount(3, 'data.media');
        expect($responseAdd->json('data.media.0.id'))->toBe($media2->id);
        expect($responseAdd->json('data.media.1.id'))->toBe($media3->id);

        // Test Remove (media1)
        $responseRemove = $this->putJson("/api/v1/galleries/{$gallery->id}", [
            'media' => [$media3->id, $media2->id]
        ]);
        $responseRemove->assertStatus(200)->assertJsonCount(2, 'data.media');
    });

    test('deleting a gallery does not delete the media items', function () {
        Sanctum::actingAs($this->editor);
        $gallery = Gallery::factory()->published()->create(['author_id' => $this->editor->id]);
        $media = Media::factory()->create();
        $gallery->media()->attach($media->id);

        $this->deleteJson("/api/v1/galleries/{$gallery->id}");

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('galleries', ['id' => $gallery->id]);
    });
});