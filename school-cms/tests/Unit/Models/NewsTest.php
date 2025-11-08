<?php

use App\Models\News;
use App\Models\User;
use App\Models\Lookups\NewsCategory;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('News Model', function () {
    it('has a slug', function () {
        $news = News::factory()->create();
        expect($news->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $news = News::factory()->create(['author_id' => $author->id]);
        expect($news->author)->toBeInstanceOf(User::class);
    });

    it('belongs to a news category', function () {
        $newsCategory = NewsCategory::factory()->create();
        $news = News::factory()->create(['news_category_id' => $newsCategory->id]);
        expect($news->newsCategory)->toBeInstanceOf(NewsCategory::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $news = News::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($news->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $news = News::factory()->create();
        expect($news->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $news = News::factory()->create();
        expect($news->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        News::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        News::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(News::published()->get())->toHaveCount(3);
    });

    it('can be scoped to recent', function () {
        News::factory()->count(5)->create(['published_at' => now()->subDays(rand(1, 10))]);
        expect(News::recent(5)->get())->toHaveCount(5);
    });

    it('calculates reading time', function () {
        $news = News::factory()->create();
        $news->setTranslation('content', 'en', str_repeat('word ', 200));
        expect($news->reading_time)->toBe(1);

        $news->setTranslation('content', 'en', str_repeat('word ', 400));
        expect($news->reading_time)->toBe(2);
    });
});