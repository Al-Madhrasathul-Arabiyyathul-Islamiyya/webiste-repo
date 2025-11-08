<?php

use App\Models\Activity;
use App\Models\ActivityPost;
use App\Models\User;
use App\Models\Lookups\ActivityPostType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ActivityPost Model', function () {
    it('has a slug', function () {
        $activityPost = ActivityPost::factory()->create();
        expect($activityPost->slug)->not->toBeEmpty();
    });

    it('belongs to an activity', function () {
        $activity = Activity::factory()->create();
        $activityPost = ActivityPost::factory()->create(['activity_id' => $activity->id]);
        expect($activityPost->activity)->toBeInstanceOf(Activity::class);
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $activityPost = ActivityPost::factory()->create(['author_id' => $author->id]);
        expect($activityPost->author)->toBeInstanceOf(User::class);
    });

    it('belongs to an activity post type', function () {
        $activityPostType = ActivityPostType::factory()->create();
        $activityPost = ActivityPost::factory()->create(['activity_post_type_id' => $activityPostType->id]);
        expect($activityPost->activityPostType)->toBeInstanceOf(ActivityPostType::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $activityPost = ActivityPost::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($activityPost->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $activityPost = ActivityPost::factory()->create();
        expect($activityPost->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $activityPost = ActivityPost::factory()->create();
        expect($activityPost->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::firstOrCreate(['name' => 'published'], ['display_name_en' => 'Published', 'display_name_dv' => 'ޝާއިޢުކުރެވިފައި', 'display_name_ar' => 'منشور']);
        $draftStatus = ContentStatus::firstOrCreate(['name' => 'draft'], ['display_name_en' => 'Draft', 'display_name_dv' => 'ޑްރާފްޓް', 'display_name_ar' => 'مسودة']);

        ActivityPost::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        ActivityPost::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(ActivityPost::published()->get())->toHaveCount(3);
    });
});