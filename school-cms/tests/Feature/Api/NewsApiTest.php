<?php

use App\Models\News;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Tests for the News API.

beforeEach(function () {
    // Using the production seeder to get realistic roles
    $this->seed('LookupTablesSeeder');
    $this->seed('ProductionRolePermissionSeeder');

    $this->superAdmin = User::where('email', 'admin@school.mv')->first();
    $this->editor = User::where('email', 'editor@school.mv')->first();
    $this->author = User::where('email', 'author@school.mv')->first();
    
    // Create a regular user with no special global roles
    $this->regularUser = User::factory()->create();
});

describe('News API: Public Endpoints (GET)', function () {
    test('can list published news articles without authentication', function () {
        News::factory(3)->published()->create(['author_id' => $this->author->id]);
        News::factory(2)->draft()->create(['author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/news');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.status', 'published');
    });

    test('returns paginated results for news', function () {
        News::factory(20)->published()->create(['author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/news?per_page=5');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.pagination.total', 20)
            ->assertJsonPath('meta.pagination.per_page', 5);
    });

    test('filters news by featured status', function () {
        News::factory(2)->published()->featured()->create(['author_id' => $this->author->id]);
        News::factory(3)->published()->create(['author_id' => $this->author->id]);

        $response = $this->getJson('/api/v1/news?featured=true');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
        
        foreach ($response->json('data') as $article) {
            expect($article['featured'])->toBeTrue();
        }
    });

    test('returns an empty array when no news exists', function () {
        $response = $this->getJson('/api/v1/news');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    });

    test('can view a single published news article', function () {
        $news = News::factory()->published()->create(['author_id' => $this->author->id]);

        $response = $this->getJson("/api/v1/news/{$news->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $news->id);
    });

    test('returns 404 for a non-existent news article', function () {
        $response = $this->getJson('/api/v1/news/9999');

        $response->assertStatus(404);
    });

    test('public user cannot view a draft news article returns 404', function () {
        $news = News::factory()->draft()->create(['author_id' => $this->author->id]);

        $response = $this->getJson("/api/v1/news/{$news->id}");

        $response->assertStatus(404);
    });
});

describe('News API: Authenticated Endpoints (POST)', function () {
    test('unauthenticated user cannot create news', function () {
        $newsData = News::factory()->make()->toArray();
        $response = $this->postJson('/api/v1/news', $newsData);

        $response->assertStatus(401);
    });

    test('user without permission cannot create news', function () {
        Sanctum::actingAs($this->regularUser);

        $newsData = News::factory()->make()->toArray();
        $response = $this->postJson('/api/v1/news', $newsData);

        $response->assertStatus(403);
    });

    test('author can create a news article', function () {
        Sanctum::actingAs($this->author);

        $newsData = [
            'slug' => 'author-news-test',
            'news_category_id' => 1, // General category
            'titles' => ['dv' => 'ލިޔުންތެރިޔާގެ ޚަބަރު', 'en' => 'Author News'],
            'contents' => ['dv' => 'މިއީ ލިޔުންތެރިޔާ ލިޔެފައިވާ ޚަބަރެކެވެ.', 'en' => 'This is a news article written by the author.'],
            'short_description' => ['dv' => 'ތަޅުލީ ޚަބަރުގެ ނަކުދު', 'en' => 'Brief summary of the news article'],
            'status' => 'draft',
        ];

        $response = $this->postJson('/api/v1/news', $newsData);

        // Debug the response structure
        if ($response->status() === 201) {
            dump('Success! Response:', $response->json());
        }

        $response->assertStatus(201)
            ->assertJsonPath('data.titles.en', 'Author News')
            ->assertJsonPath('data.author.id', $this->author->id);
    });

    test('editor can create and publish a news article', function () {
        Sanctum::actingAs($this->editor);

        $newsData = [
            'titles' => ['dv' => 'އެޑިޓަރުގެ ޚަބަރު', 'en' => 'Editor News'],
            'contents' => ['dv' => 'މިއީ އެޑިޓަރު ލިޔެފައިވާ ޚަބަރެކެވެ.', 'en' => 'This is a news article written by the editor.'],
            'status' => 'published',
            'featured' => true,
        ];

        $response = $this->postJson('/api/v1/news', $newsData);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.featured', true)
            ->assertJsonPath('data.author.id', $this->editor->id);
    });

    test('create news validates required fields', function () {
        Sanctum::actingAs($this->editor);

        $response = $this->postJson('/api/v1/news', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['titles', 'contents']);
    });
});

describe('News API: Authenticated Endpoints (PUT/DELETE)', function () {
    test('unauthenticated user cannot update news', function () {
        $news = News::factory()->create(['author_id' => $this->author->id]);
        $response = $this->putJson("/api/v1/news/{$news->id}", ['status' => 'published']);
        $response->assertStatus(401);
    });

    test('user cannot update news they do not own', function () {
        $news = News::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->regularUser);

        $response = $this->putJson("/api/v1/news/{$news->id}", ['status' => 'published']);
        $response->assertStatus(403);
    });

    test('author can update their own news article', function () {
        $news = News::factory()->draft()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->author);

        $updateData = ['titles' => ['en' => 'Updated by Author', 'dv' => 'Updated by Author']];
        $response = $this->putJson("/api/v1/news/{$news->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonPath('data.titles.en', 'Updated by Author');
    });

    test('editor can update any news article', function () {
        $news = News::factory()->draft()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->editor);

        $updateData = ['status' => 'published'];
        $response = $this->putJson("/api/v1/news/{$news->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'published');
    });

    test('returns 404 when updating a non-existent article', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->putJson('/api/v1/news/9999', ['status' => 'published']);
        $response->assertStatus(404);
    });

    test('user cannot delete news they do not own', function () {
        $news = News::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->regularUser);

        $response = $this->deleteJson("/api/v1/news/{$news->id}");
        $response->assertStatus(403);
    });

    test('editor can delete any news article', function () {
        $news = News::factory()->create(['author_id' => $this->author->id]);
        Sanctum::actingAs($this->editor);

        $response = $this->deleteJson("/api/v1/news/{$news->id}");
        $response->assertStatus(204); // Or 200 with success message
    });

    test('returns 404 when deleting a non-existent article', function () {
        Sanctum::actingAs($this->editor);
        $response = $this->deleteJson('/api/v1/news/9999');
        $response->assertStatus(404);
    });
});