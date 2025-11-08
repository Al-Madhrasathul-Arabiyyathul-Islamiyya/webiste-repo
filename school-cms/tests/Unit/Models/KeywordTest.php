<?php

use App\Models\Keyword;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Keyword Model', function () {
    it('can create a keyword', function () {
        $keyword = Keyword::factory()->create();
        expect($keyword)->toBeInstanceOf(Keyword::class)
            ->and($keyword->keyword)->not->toBeEmpty();
    });

    it('belongs to content', function () {
        $news = News::factory()->create();
        $keyword = Keyword::factory()->create([
            'content_id' => $news->id,
            'content_type' => News::class,
        ]);
        expect($keyword->content)->toBeInstanceOf(News::class);
    });

    it('can be scoped by language', function () {
        Keyword::factory()->count(3)->create(['language' => 'en']);
        Keyword::factory()->count(2)->create(['language' => 'dv']);

        expect(Keyword::forLanguage('en')->get())->toHaveCount(3);
    });

    it('can be scoped by content type', function () {
        Keyword::factory()->count(3)->create(['content_type' => News::class]);
        Keyword::factory()->count(2)->create(['content_type' => \App\Models\Page::class]);

        expect(Keyword::forContentType(News::class)->get())->toHaveCount(3);
    });

    it('can be scoped by keyword', function () {
        Keyword::factory()->create(['keyword' => 'test']);
        Keyword::factory()->create(['keyword' => 'another']);

        expect(Keyword::forKeyword('test')->get())->toHaveCount(1);
    });

    it('can get popular keywords', function () {
        Keyword::factory()->create(['keyword' => 'popular']);
        Keyword::factory()->create(['keyword' => 'popular']);
        Keyword::factory()->create(['keyword' => 'less_popular']);

        $popular = Keyword::getPopularKeywords(1);
        expect($popular->first()->keyword)->toBe('popular');
    });

    it('can add keywords', function () {
        $news = News::factory()->create();
        $keywords = [
            'en' => ['keyword1', 'keyword2'],
            'dv' => ['ކީވޯޑް1'],
        ];
        Keyword::addKeywords(News::class, $news->id, $keywords);

        expect($news->keywords)->toHaveCount(3);
    });

    it('can remove keywords', function () {
        $news = News::factory()->create();
        $keywords = [
            'en' => ['keyword1', 'keyword2'],
        ];
        Keyword::addKeywords(News::class, $news->id, $keywords);

        Keyword::removeKeywords(News::class, $news->id, 'en');
        expect($news->keywords)->toHaveCount(0);
    });
});
