<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\ActivityPost;
use App\Models\User;
use App\Models\Lookups\ActivityPostType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ActivityPost>
 */
class ActivityPostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titleEn = $this->faker->sentence; 
        $slug = \Illuminate\Support\Str::slug($titleEn); 

        return [
            'activity_id' => Activity::factory(),
            'featured' => $this->faker->boolean(20), // 20% chance of being featured
            'author_id' => User::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(),
            'event_date' => $this->faker->optional(0.3)->dateTimeBetween('now', '+3 months'),
            'event_location' => $this->faker->optional(0.3)->address(),
            'activity_post_type_id' => ActivityPostType::where('name', 'update')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
            'slug' => $slug, 
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (ActivityPost $activityPost) {
            $postTypes = ['Club Update', 'Activity Announcement', 'Achievement News', 'Event Notice', 'Meeting Minutes'];
            $postType = $this->faker->randomElement($postTypes);

            $newTitleEn = $postType . ' - ' . $this->faker->sentence; // Generate a new title for translations
            $activityPost->setTranslations('title', [
                'en' => $newTitleEn,
                'dv' => 'ހާދިސާ ޕޯސްޓް - ' . $this->faker->word,
                'ar' => 'منشور النشاط - ' . $this->faker->word,
            ]);

            $activityPost->setTranslations('content', [
                'en' => $this->faker->paragraphs(3, true),
                'dv' => 'މި ހާދިސާގެ ތަފްސީލް - ' . $this->faker->paragraph,
                'ar' => 'تفاصيل هذا النشاط - ' . $this->faker->paragraph,
            ]);

            $activityPost->setTranslations('excerpt', [
                'en' => $this->faker->sentence,
                'dv' => 'ސަރުކާރީ ޚުލާސާ - ' . $this->faker->sentence,
                'ar' => 'ملخص رسمي - ' . $this->faker->sentence,
            ]);

            // Update the slug based on the new English title
            $activityPost->slug = \Illuminate\Support\Str::slug($newTitleEn);
            $activityPost->save(); // Save the model again to persist the slug and translations
        });
    }

    /**
     * Indicate that the post is an announcement.
     */
    public function announcement(): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_post_type_id' => ActivityPostType::where('name', 'announcement')->first() ?? ActivityPostType::factory()->create(['name' => 'announcement']),
        ]);
    }

    /**
     * Indicate that the post is an event.
     */
    public function event(): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_post_type_id' => ActivityPostType::where('name', 'event')->first() ?? ActivityPostType::factory()->create(['name' => 'event']),
            'event_date' => $this->faker->dateTimeBetween('now', '+3 months'),
            'event_location' => $this->faker->address(),
        ]);
    }

    /**
     * Indicate that the post is an achievement.
     */
    public function achievement(): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_post_type_id' => ActivityPostType::where('name', 'achievement')->first() ?? ActivityPostType::factory()->create(['name' => 'achievement']),
        ]);
    }

    /**
     * Indicate that the post is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => $this->faker->dateTimeThisYear(),
        ]);
    }

    /**
     * Indicate that the post is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }
}
