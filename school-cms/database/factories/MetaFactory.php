<?php

namespace Database\Factories;

use App\Models\Meta;
use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Meta>
 */
class MetaFactory extends Factory
{
    protected $model = Meta::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = $this->faker->randomElement([
            'seo_title', 
            'seo_description', 
            'og_title', 
            'og_description', 
            'og_image',
            'twitter_title',
            'twitter_description',
            'featured_until',
            'priority',
            'template',
            'show_in_nav',
            'external_link',
            'download_count',
            'view_count'
        ]);
        
        // Generate appropriate value based on key
        $value = match ($key) {
            'seo_title', 'og_title', 'twitter_title' => $this->faker->sentence(4),
            'seo_description', 'og_description', 'twitter_description' => $this->faker->paragraph,
            'og_image' => $this->faker->imageUrl(1200, 630),
            'featured_until' => $this->faker->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d H:i:s'),
            'priority' => $this->faker->numberBetween(1, 10),
            'template' => $this->faker->randomElement(['default', 'featured', 'minimal', 'detailed']),
            'show_in_nav' => $this->faker->boolean(),
            'external_link' => $this->faker->url(),
            'download_count', 'view_count' => $this->faker->numberBetween(0, 1000),
            default => $this->faker->words(3, true)
        };
        
        return [
            'metable_type' => News::class, // Default to News, can be overridden
            'metable_id' => News::factory(),
            'key' => $key,
            'value' => $value,
        ];
    }

    /**
     * State for specific metable model
     */
    public function forModel(string $modelClass, int $modelId): static
    {
        return $this->state(fn (array $attributes) => [
            'metable_type' => $modelClass,
            'metable_id' => $modelId,
        ]);
    }

    /**
     * State for specific key
     */
    public function key(string $key): static
    {
        return $this->state(fn (array $attributes) => [
            'key' => $key,
        ]);
    }

    /**
     * State for SEO meta data
     */
    public function seo(): static
    {
        return $this->state(fn (array $attributes) => [
            'key' => 'seo_title',
            'value' => $this->faker->sentence(6),
        ]);
    }

    /**
     * State for Open Graph meta data
     */
    public function openGraph(): static
    {
        return $this->state(fn (array $attributes) => [
            'key' => 'og_title',
            'value' => $this->faker->sentence(5),
        ]);
    }

    /**
     * State for boolean values
     */
    public function boolean(): static
    {
        return $this->state(fn (array $attributes) => [
            'key' => 'show_in_nav',
            'value' => $this->faker->boolean(),
        ]);
    }

    /**
     * State for numeric values
     */
    public function numeric(): static
    {
        return $this->state(fn (array $attributes) => [
            'key' => 'priority',
            'value' => $this->faker->numberBetween(1, 10),
        ]);
    }
}