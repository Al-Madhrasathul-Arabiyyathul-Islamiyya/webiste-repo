<?php

use App\Models\Activity;
use App\Models\User;
use App\Models\Lookups\ActivityType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Activity Model', function () {
    it('has a slug', function () {
        $activity = Activity::factory()->create();
        expect($activity->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $activity = Activity::factory()->create(['author_id' => $author->id]);
        expect($activity->author)->toBeInstanceOf(User::class);
    });

    it('belongs to an activity type', function () {
        $activityType = ActivityType::factory()->create();
        $activity = Activity::factory()->create(['activity_type_id' => $activityType->id]);
        expect($activity->activityType)->toBeInstanceOf(ActivityType::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $activity = Activity::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($activity->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many posts', function () {
        $activity = Activity::factory()->create();
        expect($activity->posts)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many moderators', function () {
        $activity = Activity::factory()->create();
        expect($activity->moderators)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    // This is not a thing I believe.
    // it('has many announcements', function () {
    //     $activity = Activity::factory()->create();
    //     expect($activity->announcements)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    // });

    it('has many keywords', function () {
        $activity = Activity::factory()->create();
        expect($activity->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $activity = Activity::factory()->create();
        expect($activity->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Activity::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Activity::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Activity::published()->get())->toHaveCount(3);
    });

    it('can be scoped to clubs', function () {
        $clubType = ActivityType::factory()->create(['name' => 'club']);
        $uniformBodyType = ActivityType::factory()->create(['name' => 'uniform_body']);

        Activity::factory()->count(3)->create(['activity_type_id' => $clubType->id]);
        Activity::factory()->count(2)->create(['activity_type_id' => $uniformBodyType->id]);

        expect(Activity::clubs()->get())->toHaveCount(3);
    });

    it('can be scoped to uniform bodies', function () {
        $clubType = ActivityType::factory()->create(['name' => 'club']);
        $uniformBodyType = ActivityType::factory()->create(['name' => 'uniform_body']);

        Activity::factory()->count(3)->create(['activity_type_id' => $clubType->id]);
        Activity::factory()->count(2)->create(['activity_type_id' => $uniformBodyType->id]);

        expect(Activity::uniformBodies()->get())->toHaveCount(2);
    });
});