<?php

namespace Tests\Feature\Api\Contract;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

describe('News API Contract Tests', function () {
    uses(RefreshDatabase::class);

    beforeEach(function () {
        $this->seed('LookupTablesSeeder');
        $this->seed('ProductionRolePermissionSeeder');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->token = $this->admin->createToken('test-token')->plainTextToken;
    });

    test('GET /news returns paginated news with keywords and meta', function () {
        News::factory(10)->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/v1/news');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'created_at',
                        'updated_at',
                        'titles',
                        'contents',
                        'featured',
                        'media',
                        'author',
                        'status',
                        'keywords',
                        'meta' => [
                            'og_image',
                            'meta_description',
                        ],
                    ],
                ],
                'meta' => [
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                        'has_more_pages',
                    ],
                ],
            ])
            ->assertJsonPath('status', 'success');
    });

    test('GET /news/{id} returns a single news article with keywords and meta', function () {
        $news = News::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/v1/news/' . $news->id);
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id',
                    'created_at',
                    'updated_at',
                    'titles',
                    'contents',
                    'featured',
                    'media',
                    'author',
                    'status',
                    'keywords',
                    'meta' => [
                        'og_image',
                        'meta_description',
                    ],
                ],
            ])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $news->id);
    });

    test('POST /news with invalid data returns validation error', function () {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/v1/news', [
            'titles' => 'not an array',
            'contents' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'status',
                'error' => [
                    'message',
                    'validation' => [
                        'titles',
                        'contents',
                    ],
                ],
            ])
            ->assertJsonPath('status', 'error');
    });

    test('GET /news/{id} for non-existent ID returns not found error', function () {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/v1/news/9999');

        $response->assertStatus(404)
            ->assertJsonStructure([
                'status',
                'error' => [
                    'message',
                ],
            ])
            ->assertJsonPath('status', 'error');
    });

    test('Accessing protected news endpoint without authentication returns unauthorized error', function () {
        $response = $this->postJson('/api/v1/news', [
            'title' => ['en' => 'Test Title'],
            'content' => ['en' => 'Test Content']
        ]); 

        $response->assertStatus(401)
            ->assertJsonStructure([
                'status',
                'error' => [
                    'message',
                ],
            ])
            ->assertJsonPath('status', 'error');
    });
});
