<?php

use App\Models\Page;
use App\Models\User;
use App\Models\Lookups\PageContentType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

describe('Page Model', function () {
    it('has a slug', function () {
        $page = Page::factory()->create();
        expect($page->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $page = Page::factory()->create(['author_id' => $author->id]);
        expect($page->author)->toBeInstanceOf(User::class);
    });

    it('belongs to a page content type', function () {
        $pageContentType = PageContentType::factory()->create();
        $page = Page::factory()->create(['page_content_type_id' => $pageContentType->id]);
        expect($page->pageContentType)->toBeInstanceOf(PageContentType::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $page = Page::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($page->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $page = Page::factory()->create();
        expect($page->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $page = Page::factory()->create();
        expect($page->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Page::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Page::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Page::published()->get())->toHaveCount(3);
    });

    it('can be scoped by type', function () {
        $type1 = PageContentType::factory()->create();
        $type2 = PageContentType::factory()->create();

        Page::factory()->count(3)->create(['page_content_type_id' => $type1->id]);
        Page::factory()->count(2)->create(['page_content_type_id' => $type2->id]);

        expect(Page::byType($type1->name)->get())->toHaveCount(3);
    });

    it('can be scoped to institutional', function () {
        $institutionalType = PageContentType::factory()->create(['name' => 'institutional']);
        $generalType = PageContentType::factory()->create(['name' => 'general']);

        Page::factory()->count(3)->create(['page_content_type_id' => $institutionalType->id]);
        Page::factory()->count(2)->create(['page_content_type_id' => $generalType->id]);

        expect(Page::institutional()->get())->toHaveCount(3);
    });

    it('calculates reading time', function () {
        $page = Page::factory()->create();
        $page->setTranslation('content', 'en', str_repeat('word ', 200));
        expect($page->reading_time)->toBe(1);

        $page->setTranslation('content', 'en', str_repeat('word ', 400));
        expect($page->reading_time)->toBe(2);
    });

    it('can find by type and slug', function () {
        $pageContentType = PageContentType::factory()->create(['name' => 'institutional']);
        $page = Page::factory()->published()->create(['page_content_type_id' => $pageContentType->id]);
        $page->setTranslation('title', 'en', 'About Us');
        $page->slug = Str::slug($page->getTranslation('title', 'en'));
        $page->save();

        $foundPage = Page::findByTypeAndSlug('institutional', 'about-us');
        expect($foundPage->id)->toBe($page->id);
    });

    it('can get institutional pages', function () {
        $institutionalType = PageContentType::factory()->create(['name' => 'institutional']);
        $generalType = PageContentType::factory()->create(['name' => 'general']);

        Page::factory()->count(3)->published()->create(['page_content_type_id' => $institutionalType->id]);
        Page::factory()->count(2)->published()->create(['page_content_type_id' => $generalType->id]);

        expect(Page::getInstitutionalPages())->toHaveCount(3);
    });
});
