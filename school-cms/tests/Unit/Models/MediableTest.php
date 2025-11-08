<?php

use App\Models\Mediable;
use App\Models\Media;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Mediable Model', function () {
    it('can create a mediable record', function () {
        $mediable = Mediable::factory()->create();
        expect($mediable)->toBeInstanceOf(Mediable::class)
            ->and($mediable->media_id)->not->toBeNull();
    });

    it('belongs to a media', function () {
        $media = Media::factory()->create();
        $mediable = Mediable::factory()->create(['media_id' => $media->id]);
        expect($mediable->media)->toBeInstanceOf(Media::class);
    });

    it('belongs to a mediable model', function () {
        $news = News::factory()->create();
        $mediable = Mediable::factory()->create([
            'mediable_id' => $news->id,
            'mediable_type' => News::class,
        ]);
        expect($mediable->mediable)->toBeInstanceOf(News::class);
    });

    it('can be scoped by collection', function () {
        Mediable::factory()->count(3)->create(['collection' => 'images']);
        Mediable::factory()->count(2)->create(['collection' => 'documents']);

        expect(Mediable::collection('images')->get())->toHaveCount(3);
    });

    it('can be scoped by order', function () {
        Mediable::factory()->create(['sort_order' => 2]);
        Mediable::factory()->create(['sort_order' => 1]);

        $ordered = Mediable::ordered()->get();
        expect($ordered->first()->sort_order)->toBe(1);
    });
});
