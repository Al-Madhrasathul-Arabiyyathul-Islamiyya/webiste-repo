<?php

use App\Models\Announcement;
use App\Models\User;
use App\Models\Lookups\AnnouncementPriority;
use App\Models\Lookups\AnnouncementType;
use App\Models\Lookups\AudienceType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Announcement Model', function () {
    it('has a slug', function () {
        $announcement = Announcement::factory()->create();
        expect($announcement->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $announcement = Announcement::factory()->create(['author_id' => $author->id]);
        expect($announcement->author)->toBeInstanceOf(User::class);
    });

    it('belongs to an announcement priority', function () {
        $announcementPriority = AnnouncementPriority::factory()->create();
        $announcement = Announcement::factory()->create(['announcement_priority_id' => $announcementPriority->id]);
        expect($announcement->announcementPriority)->toBeInstanceOf(AnnouncementPriority::class);
    });

    it('belongs to an announcement type', function () {
        $announcementType = AnnouncementType::factory()->create();
        $announcement = Announcement::factory()->create(['announcement_type_id' => $announcementType->id]);
        expect($announcement->announcementType)->toBeInstanceOf(AnnouncementType::class);
    });

    it('belongs to an audience type', function () {
        $audienceType = AudienceType::factory()->create();
        $announcement = Announcement::factory()->create(['audience_type_id' => $audienceType->id]);
        expect($announcement->audienceType)->toBeInstanceOf(AudienceType::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $announcement = Announcement::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($announcement->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $announcement = Announcement::factory()->create();
        expect($announcement->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $announcement = Announcement::factory()->create();
        expect($announcement->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Announcement::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Announcement::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Announcement::published()->get())->toHaveCount(3);
    });

    it('can be scoped to sticky', function () {
        Announcement::factory()->count(3)->create(['sticky' => true]);
        Announcement::factory()->count(2)->create(['sticky' => false]);

        expect(Announcement::sticky()->get())->toHaveCount(3);
    });

    it('can be scoped to active', function () {
        Announcement::factory()->create(['expires_at' => now()->addDay()]);
        Announcement::factory()->create(['expires_at' => now()->subDay()]);
        Announcement::factory()->create(['expires_at' => null]);

        expect(Announcement::active()->get())->toHaveCount(2);
    });
});