<?php

namespace Database\Factories;

use App\Models\Gallery;
use App\Models\User;
use App\Models\Lookups\GalleryCategory;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => $this->faker->slug,
            'featured' => $this->faker->boolean(25), // 25% chance of being featured
            'author_id' => User::factory(),
            'published_at' => now(),
            'event_date' => $this->faker->optional(0.6)->dateTimeThisYear(),
            'location' => $this->faker->optional(0.7)->address(),
            'photographer' => $this->faker->optional(0.4)->name(),
            'total_photos' => $this->faker->numberBetween(5, 50),
            'view_count' => $this->faker->numberBetween(0, 500),
            'download_count' => $this->faker->numberBetween(0, 100),
            'gallery_category_id' => GalleryCategory::where('name', 'events')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Gallery $gallery) {
            // Set multilingual content using HasTranslations trait
            $galleryTypes = ['School Event Photos', 'Cultural Program', 'Sports Activities', 'Academic Ceremony', 'Student Activities', 'Graduation Gallery'];
            $galleryType = $this->faker->randomElement($galleryTypes);
            
            $gallery->setTranslation('title', 'en', $galleryType);
            $gallery->setTranslation('title', 'dv', 'ފޮޓޯ ގެލެރީ - ' . $this->faker->word);
            $gallery->setTranslation('title', 'ar', 'معرض الصور - ' . $this->faker->word);
            
            $gallery->setTranslation('description', 'en', $this->faker->paragraph);
            $gallery->setTranslation('description', 'dv', 'ފޮޓޯ ގެލެރީގެ ތަފްސީލް - ' . $this->faker->sentence);
            $gallery->setTranslation('description', 'ar', 'وصف المعرض - ' . $this->faker->sentence);
            
            $gallery->save();
        });
    }

    /**
     * Indicate that the gallery is for events.
     */
    public function events(): static
    {
        return $this->state(fn (array $attributes) => [
            'gallery_category_id' => GalleryCategory::where('name', 'events')->first() ?? GalleryCategory::factory()->create(['name' => 'events']),
            'event_date' => $this->faker->dateTimeThisYear(),
            'location' => $this->faker->address(),
        ]);
    }

    /**
     * Indicate that the gallery is for activities.
     */
    public function activities(): static
    {
        return $this->state(fn (array $attributes) => [
            'gallery_category_id' => GalleryCategory::where('name', 'activities')->first() ?? GalleryCategory::factory()->create(['name' => 'activities']),
        ]);
    }

    /**
     * Indicate that the gallery is for graduation.
     */
    public function graduation(): static
    {
        return $this->state(fn (array $attributes) => [
            'gallery_category_id' => GalleryCategory::where('name', 'graduation')->first() ?? GalleryCategory::factory()->create(['name' => 'graduation']),
            'event_date' => $this->faker->dateTimeThisYear(),
            'location' => 'Main Auditorium',
        ]);
    }

    /**
     * Indicate that the gallery is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => $this->faker->dateTimeThisYear(),
        ]);
    }

    /**
     * Indicate that the gallery is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the gallery has complete metadata.
     */
    public function withMetadata(): static
    {
        return $this->state(fn (array $attributes) => [
            'photographer' => $this->faker->name(),
            'event_date' => $this->faker->dateTimeThisYear(),
            'location' => $this->faker->address(),
        ]);
    }
}
