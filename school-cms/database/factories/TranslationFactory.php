<?php

namespace Database\Factories;

use App\Models\News;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $contentType = $this->faker->randomElement(['simple', 'rich']);
        
        // Create unique field names to avoid unique constraint violations
        $baseField = $this->faker->randomElement(['title', 'content', 'excerpt', 'description']);
        $field = $baseField . '_' . $this->faker->uuid();  // Make field unique
        
        $locale = $this->faker->randomElement(['en', 'dv', 'ar']);
        
        return [
            'translatable_type' => News::class, // Default to News, can be overridden
            'translatable_id' => News::factory(),
            'field' => $field,
            'locale' => $locale,
            'content_type' => $contentType,
            'text_content' => $contentType === 'simple' ? $this->faker->paragraph : null,
            'rich_content' => $contentType === 'rich' ? [
                'ops' => [
                    ['insert' => $this->faker->paragraph],
                    ['insert' => "\n"]
                ]
            ] : null,
        ];
    }

    /**
     * State for simple text content
     */
    public function simple(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_type' => 'simple',
            'text_content' => $this->faker->paragraph,
            'rich_content' => null,
        ]);
    }

    /**
     * State for rich content
     */
    public function rich(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_type' => 'rich',
            'text_content' => null,
            'rich_content' => [
                'ops' => [
                    ['insert' => $this->faker->paragraph],
                    ['insert' => "\n"]
                ]
            ],
        ]);
    }

    /**
     * State for specific locale
     */
    public function locale(string $locale): static
    {
        return $this->state(fn (array $attributes) => [
            'locale' => $locale,
        ]);
    }

    /**
     * State for specific field
     */
    public function field(string $field): static
    {
        return $this->state(fn (array $attributes) => [
            'field' => $field,
        ]);
    }

    /**
     * State for specific translatable model
     */
    public function forModel(string $modelClass, int $modelId): static
    {
        return $this->state(fn (array $attributes) => [
            'translatable_type' => $modelClass,
            'translatable_id' => $modelId,
        ]);
    }
}