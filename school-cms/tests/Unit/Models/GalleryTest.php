<?php

use App\Models\Gallery;
use App\Models\User;
use App\Models\Lookups\GalleryCategory;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Gallery Model', function () {
    it('has a slug', function () {
        $gallery = Gallery::factory()->create();
        expect($gallery->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $gallery = Gallery::factory()->create(['author_id' => $author->id]);
        expect($gallery->author)->toBeInstanceOf(User::class);
    });

    it('belongs to a gallery category', function () {
        $galleryCategory = GalleryCategory::factory()->create();
        $gallery = Gallery::factory()->create(['gallery_category_id' => $galleryCategory->id]);
        expect($gallery->galleryCategory)->toBeInstanceOf(GalleryCategory::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $gallery = Gallery::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($gallery->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $gallery = Gallery::factory()->create();
        expect($gallery->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $gallery = Gallery::factory()->create();
        expect($gallery->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Gallery::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Gallery::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Gallery::published()->get())->toHaveCount(3);
    });

    it('can get image count', function () {
        $gallery = Gallery::factory()->create();
        expect($gallery->image_count)->toBe(0);
    });
});
