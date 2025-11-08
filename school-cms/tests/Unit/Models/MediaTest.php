<?php

use App\Models\Media;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

describe('Media Model', function () {
    it('can create a media record', function () {
        $media = Media::factory()->create();
        expect($media)->toBeInstanceOf(Media::class)
            ->and($media->file_name)->not->toBeEmpty();
    });

    it('belongs to a mediable model', function () {
        $news = News::factory()->create();
        $media = Media::factory()->create([
            'mediable_id' => $news->id,
            'mediable_type' => News::class,
        ]);
        expect($media->mediable)->toBeInstanceOf(News::class);
    });

    it('can get url for media', function () {
        $media = Media::factory()->create();
        $url = $media->getUrl();
        expect($url)->toContain(Storage::url('media/' . $media->file_name));
    });

    it('can get url for conversion', function () {
        $media = Media::factory()->create([
            'generated_conversions' => ['thumb' => 'media/conversions/thumb_test.jpg']
        ]);
        $url = $media->getUrl('thumb');
        expect($url)->toContain(Storage::url('media/conversions/thumb_test.jpg'));
    });

    it('can get path for media', function () {
        $media = Media::factory()->create();
        $path = $media->getPath();
        expect($path)->toContain(Storage::disk($media->disk)->path('media/' . $media->file_name));
    });

    it('can get path for conversion', function () {
        $media = Media::factory()->create([
            'generated_conversions' => ['thumb' => 'media/conversions/thumb_test.jpg']
        ]);
        $path = $media->getPath('thumb');
        expect($path)->toContain(Storage::disk($media->disk)->path('media/conversions/thumb_test.jpg'));
    });

    it('deletes associated files when media record is deleted', function () {
        $media = Media::factory()->create();
        Storage::disk('public')->put('media/' . $media->file_name, 'dummy content');
        Storage::disk('public')->put('media/conversions/thumb_' . $media->file_name, 'dummy thumb');

        $media->generated_conversions = ['thumb' => 'media/conversions/thumb_' . $media->file_name];
        $media->save();

        $media->delete();

        Storage::disk('public')->assertMissing('media/' . $media->file_name);
        Storage::disk('public')->assertMissing('media/conversions/thumb_' . $media->file_name);
    });

    it('can determine if it is an image', function () {
        $imageMedia = Media::factory()->create(['mime_type' => 'image/jpeg']);
        $documentMedia = Media::factory()->create(['mime_type' => 'application/pdf']);

        expect($imageMedia->isImage())->toBeTrue();
        expect($documentMedia->isImage())->toBeFalse();
    });

    it('can get human readable size', function () {
        $media = Media::factory()->create(['size' => 1024]); // 1 KB
        expect($media->getHumanReadableSize())->toBe('1 KB');

        $media = Media::factory()->create(['size' => 1024 * 1024]); // 1 MB
        expect($media->getHumanReadableSize())->toBe('1 MB');
    });
});
