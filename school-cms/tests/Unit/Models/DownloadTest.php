<?php

use App\Models\Download;
use App\Models\User;
use App\Models\Lookups\DownloadCategory;
use App\Models\Lookups\DownloadFileType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Download Model', function () {
    it('has a slug', function () {
        $download = Download::factory()->create();
        expect($download->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $download = Download::factory()->create(['author_id' => $author->id]);
        expect($download->author)->toBeInstanceOf(User::class);
    });

    it('belongs to a download category', function () {
        $downloadCategory = DownloadCategory::factory()->create();
        $download = Download::factory()->create(['download_category_id' => $downloadCategory->id]);
        expect($download->downloadCategory)->toBeInstanceOf(DownloadCategory::class);
    });

    it('belongs to a download file type', function () {
        $downloadFileType = DownloadFileType::factory()->create();
        $download = Download::factory()->create(['download_file_type_id' => $downloadFileType->id]);
        expect($download->downloadFileType)->toBeInstanceOf(DownloadFileType::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $download = Download::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($download->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $download = Download::factory()->create();
        expect($download->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $download = Download::factory()->create();
        expect($download->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Download::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Download::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Download::published()->get())->toHaveCount(3);
    });

    it('can be scoped by category', function () {
        $category1 = DownloadCategory::factory()->create();
        $category2 = DownloadCategory::factory()->create();

        Download::factory()->count(3)->create(['download_category_id' => $category1->id]);
        Download::factory()->count(2)->create(['download_category_id' => $category2->id]);

        expect(Download::byCategory($category1->name)->get())->toHaveCount(3);
    });

    it('can increment download count', function () {
        $download = Download::factory()->create(['download_count' => 0]);
        $download->incrementDownloadCount();
        expect($download->fresh()->download_count)->toBe(1);
    });
});