<?php

use App\Models\Translation;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Translation Model', function () {
    it('can create a translation record', function () {
        $translation = Translation::factory()->create();
        expect($translation)->toBeInstanceOf(Translation::class)
            ->and($translation->field)->not->toBeEmpty();
    });

    it('belongs to a translatable model', function () {
        $news = News::factory()->create();
        $translation = Translation::factory()->create([
            'translatable_id' => $news->id,
            'translatable_type' => News::class,
        ]);
        expect($translation->translatable)->toBeInstanceOf(News::class);
    });

    it('returns text_content for simple content type', function () {
        $translation = Translation::factory()->create([
            'content_type' => 'simple',
            'text_content' => 'Simple text',
            'rich_content' => null,
        ]);
        expect($translation->value)->toBe('Simple text');
        expect($translation->content)->toBe('Simple text');
    });

    it('returns rich_content for rich content type', function () {
        $richContent = ['ops' => [['insert' => 'Rich text']]];
        $translation = Translation::factory()->create([
            'content_type' => 'rich',
            'text_content' => null,
            'rich_content' => $richContent,
        ]);
        expect($translation->value)->toBe($richContent);
        expect($translation->content)->toBe($richContent);
    });
});
