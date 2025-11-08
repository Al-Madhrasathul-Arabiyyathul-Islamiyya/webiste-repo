<?php

use App\Models\Meta;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Meta Model', function () {
    it('can create a meta record', function () {
        $meta = Meta::factory()->create();
        expect($meta)->toBeInstanceOf(Meta::class)
            ->and($meta->key)->not->toBeEmpty();
    });

    it('belongs to a metable model', function () {
        $news = News::factory()->create();
        $meta = Meta::factory()->create([
            'metable_id' => $news->id,
            'metable_type' => News::class,
        ]);
        expect($meta->metable)->toBeInstanceOf(News::class);
    });

    it('can be scoped by key', function () {
        Meta::factory()->count(3)->create(['key' => 'seo_title']);
        Meta::factory()->count(2)->create(['key' => 'og_image']);

        expect(Meta::forKey('seo_title')->get())->toHaveCount(3);
    });

    it('can be scoped by model', function () {
        $news = News::factory()->create();
        Meta::factory()->count(3)->create(['metable_id' => $news->id, 'metable_type' => News::class]);
        Meta::factory()->count(2)->create(['metable_id' => News::factory()->create()->id, 'metable_type' => News::class]);

        expect(Meta::forModel($news)->get())->toHaveCount(3);
    });

    it('can set meta', function () {
        $news = News::factory()->create();
        Meta::setMeta($news, 'seo_title', 'My SEO Title');
        expect(Meta::getMeta($news, 'seo_title'))->toBe('My SEO Title');
    });

    it('can get meta', function () {
        $news = News::factory()->create();
        Meta::setMeta($news, 'seo_title', 'My SEO Title');
        expect(Meta::getMeta($news, 'seo_title'))->toBe('My SEO Title');
    });

    it('can remove meta', function () {
        $news = News::factory()->create();
        Meta::setMeta($news, 'seo_title', 'My SEO Title');
        Meta::removeMeta($news, 'seo_title');
        expect(Meta::getMeta($news, 'seo_title'))->toBeNull();
    });

    it('can get all meta', function () {
        $news = News::factory()->create();
        Meta::setMeta($news, 'seo_title', 'My SEO Title');
        Meta::setMeta($news, 'og_image', 'image.jpg');

        $allMeta = Meta::getAllMeta($news);
        expect($allMeta)->toHaveCount(2)
            ->and($allMeta['seo_title'])->toBe('My SEO Title')
            ->and($allMeta['og_image'])->toBe('image.jpg');
    });
});
