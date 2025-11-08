<?php

use App\Models\Announcement;
use App\Models\Download;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use App\Models\User;

// Tests for the Search API.

beforeEach(function () {
    $this->seed('ProductionRolePermissionSeeder');
    $author = User::where('email', 'author@school.mv')->first();

    // Create a variety of content to search across
    News::factory()->published()->create(['author_id' => $author->id, 'titles' => ['en' => 'News about primary education', 'dv' => 'News about primary education']]);
    Event::factory()->published()->create(['author_id' => $author->id, 'titles' => ['en' => 'The annual award ceremony', 'dv' => 'The annual award ceremony']]);
    Page::factory()->published()->create(['author_id' => $author->id, 'titles' => ['en' => 'A page about school history', 'dv' => 'A page about school history']]);
    Download::factory()->published()->create(['author_id' => $author->id, 'titles' => ['en' => 'Download the official registration form', 'dv' => 'Download the official registration form']]);
    Announcement::factory()->published()->create(['author_id' => $author->id, 'titles' => ['en' => 'An important announcement regarding education', 'dv' => 'An important announcement regarding education']]);

    // Create a draft item that should not appear in public search
    News::factory()->draft()->create(['author_id' => $author->id, 'titles' => ['en' => 'Draft about education reform', 'dv' => 'Draft about education reform']]);
});

describe('Search API', function () {
    test('search returns results from multiple content types', function () {
        $response = $this->getJson('/api/v1/search?q=education');
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data.results'); // News and Announcement
    });

    test('search only returns published content', function () {
        $response = $this->getJson('/api/v1/search?q=reform');
        $response->assertStatus(200)
            ->assertJsonCount(0, 'data.results');
    });

    test('can filter search results by type', function () {
        $response = $this->getJson('/api/v1/search?q=education&type=news');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.type', 'news');
    });

    test('response has correct structure with highlights and stats', function () {
        $response = $this->getJson('/api/v1/search?q=ceremony');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'results' => [ '*' => ['id', 'type', 'title', 'url', 'highlights'] ],
                ],
                'meta' => ['pagination', 'total_by_type']
            ])
            ->assertJsonPath('meta.total_by_type.events', 1);
    });

    test('validates that query parameter is required', function () {
        $response = $this->getJson('/api/v1/search');
        $response->assertStatus(422)->assertJsonValidationErrors('q');
    });

    test('validates query parameter min length', function () {
        $response = $this->getJson('/api/v1/search?q=a');
        $response->assertStatus(422)->assertJsonValidationErrors('q');
    });
});