<?php

use App\Models\Event;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the Events API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    $this->regularUser = User::factory()->create();
});

describe('Events API: Public Endpoints', function () {
    test('can list published events', function () {
        Event::factory(3)->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson('/api/v1/events');
        $response->assertStatus(200)->assertJsonCount(3, 'data');
    });

    test('can filter events by date range', function () {
        Event::factory()->published()->create(['start_datetime' => now()->subDays(5), 'author_id' => $this->author->id]);
        Event::factory()->published()->create(['start_datetime' => now()->addDays(5), 'author_id' => $this->author->id]);
        Event::factory()->published()->create(['start_datetime' => now()->addDays(15), 'author_id' => $this->author->id]);

        $from = now()->format('Y-m-d');
        $to = now()->addDays(10)->format('Y-m-d');

        $response = $this->getJson("/api/v1/events?from={$from}&to={$to}");
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    });

    test('can fetch a single published event by id', function () {
        $event = Event::factory()->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson("/api/v1/events/{$event->id}");
        $response->assertStatus(200)->assertJsonPath('data.id', $event->id);
    });

    test('response structure includes venue and datetime info', function () {
        $event = Event::factory()->published()->create(['author_id' => $this->author->id]);
        $response = $this->getJson("/api/v1/events/{$event->id}");
        $response->assertStatus(200)->assertJsonStructure([
            'data' => ['id', 'titles', 'contents', 'start_datetime', 'end_datetime', 'venue']
        ]);
    });
});

describe('Events API: Authenticated Actions', function () {
    test('user with permission can create an event', function () {
        Sanctum::actingAs($this->editor);
        $eventData = [
            'titles' => ['dv' => 'New Event', 'en' => 'New Event'],
            'contents' => ['dv' => 'Content', 'en' => 'Content'],
            'start_datetime' => now()->addDay()->toIso8601String(),
            'end_datetime' => now()->addDay()->addHours(2)->toIso8601String(),
            'venue' => 'School Hall',
            'status' => 'published',
        ];

        $response = $this->postJson('/api/v1/events', $eventData);
        $response->assertStatus(201)->assertJsonPath('data.venue', 'School Hall');
    });

    test('user without permission cannot create an event', function () {
        Sanctum::actingAs($this->regularUser);
        $response = $this->postJson('/api/v1/events', []);
        $response->assertStatus(403);
    });

    test('validates required fields and date order', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->postJson('/api/v1/events', [
            'titles' => ['dv' => 't', 'en' => 't'],
            'contents' => ['dv' => 'c', 'en' => 'c'],
            'start_datetime' => now()->addDay()->toIso8601String(),
            'end_datetime' => now()->addDay()->subHour()->toIso8601String(), // End is before start
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['venue', 'end_datetime']);
    });

    test('author can update their own event', function () {
        $event = Event::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->author);

        $response = $this->putJson("/api/v1/events/{$event->id}", ['venue' => 'New Venue']);
        $response->assertStatus(200)->assertJsonPath('data.venue', 'New Venue');
    });

    test('author cannot update another user\'s event', function () {
        $event = Event::factory()->create(['author_id' => $this->editor->id]);
        Sanctum::actingAs($this->author);

        $response = $this->putJson("/api/v1/events/{$event->id}", ['venue' => 'New Venue']);
        $response->assertStatus(403);
    });

    test('editor can delete any event', function () {
        $event = Event::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->editor);

        $response = $this->deleteJson("/api/v1/events/{$event->id}");
        $response->assertStatus(204);
    });
});