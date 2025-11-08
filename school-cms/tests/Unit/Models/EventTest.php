<?php

use App\Models\Event;
use App\Models\User;
use App\Models\Lookups\EventStatus;
use App\Models\Lookups\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Event Model', function () {
    it('has a slug', function () {
        $event = Event::factory()->create();
        expect($event->slug)->not->toBeEmpty();
    });

    it('belongs to an author', function () {
        $author = User::factory()->create();
        $event = Event::factory()->create(['author_id' => $author->id]);
        expect($event->author)->toBeInstanceOf(User::class);
    });

    it('belongs to an event status', function () {
        $eventStatus = EventStatus::factory()->create();
        $event = Event::factory()->create(['event_status_id' => $eventStatus->id]);
        expect($event->eventStatus)->toBeInstanceOf(EventStatus::class);
    });

    it('belongs to a content status', function () {
        $contentStatus = ContentStatus::factory()->create();
        $event = Event::factory()->create(['content_status_id' => $contentStatus->id]);
        expect($event->status)->toBeInstanceOf(ContentStatus::class);
    });

    it('has many keywords', function () {
        $event = Event::factory()->create();
        expect($event->keywords)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many meta', function () {
        $event = Event::factory()->create();
        expect($event->meta)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to published', function () {
        $publishedStatus = ContentStatus::factory()->create(['name' => 'published']);
        $draftStatus = ContentStatus::factory()->create(['name' => 'draft']);

        Event::factory()->count(3)->create(['content_status_id' => $publishedStatus->id]);
        Event::factory()->count(2)->create(['content_status_id' => $draftStatus->id]);

        expect(Event::published()->get())->toHaveCount(3);
    });

    it('can be scoped to upcoming', function () {
        Event::factory()->create(['event_start' => now()->addDay()]);
        Event::factory()->create(['event_start' => now()->subDay()]);

        expect(Event::upcoming()->get())->toHaveCount(1);
    });

    it('can be scoped to past', function () {
        Event::factory()->create(['event_end' => now()->addDay()]);
        Event::factory()->create(['event_end' => now()->subDay()]);

        expect(Event::past()->get())->toHaveCount(1);
    });

    it('can be scoped to ongoing', function () {
        Event::factory()->create(['event_start' => now()->subDay(), 'event_end' => now()->addDay()]);
        Event::factory()->create(['event_start' => now()->addDay(), 'event_end' => now()->addDay()]);

        expect(Event::ongoing()->get())->toHaveCount(1);
    });
});