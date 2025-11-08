<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use App\Models\Lookups\AnnouncementPriority;
use App\Models\Lookups\AnnouncementType;
use App\Models\Lookups\AudienceType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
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
            'featured' => $this->faker->boolean(40), // 40% chance of being featured
            'sticky' => $this->faker->boolean(20), // 20% chance of being sticky
            'author_id' => User::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(),
            'expires_at' => $this->faker->optional(0.6)->dateTimeBetween('+1 week', '+3 months'),
            'requires_acknowledgment' => $this->faker->boolean(30),
            'view_count' => $this->faker->numberBetween(0, 300),
            'acknowledgment_count' => $this->faker->numberBetween(0, 50),
            'announcement_priority_id' => AnnouncementPriority::where('name', 'medium')->first()?->id ?? 1,
            'announcement_type_id' => AnnouncementType::where('name', 'general')->first()?->id ?? 1,
            'audience_type_id' => AudienceType::where('name', 'all')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Announcement $announcement) {
            // Set multilingual content using HasTranslations trait
            $announcement->setTranslation('title', 'en', $this->faker->sentence);
            $announcement->setTranslation('title', 'dv', 'އިޢުލާން - ' . $this->faker->word);
            $announcement->setTranslation('title', 'ar', 'إعلان - ' . $this->faker->word);
            
            $announcement->setTranslation('content', 'en', $this->faker->paragraphs(3, true));
            $announcement->setTranslation('content', 'dv', 'އިޢުލާނުގެ ތަފްސީލް - ' . $this->faker->paragraph);
            $announcement->setTranslation('content', 'ar', 'تفاصيل الإعلان - ' . $this->faker->paragraph);
            
            $announcement->setTranslation('excerpt', 'en', $this->faker->paragraph);
            $announcement->setTranslation('excerpt', 'dv', 'ވާތަފްސީލް - ' . $this->faker->sentence);
            $announcement->setTranslation('excerpt', 'ar', 'وصف - ' . $this->faker->sentence);
            
            $announcement->save();
        });
    }

    /**
     * Indicate that the announcement is urgent priority.
     */
    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'announcement_priority_id' => AnnouncementPriority::where('name', 'urgent')->first() ?? AnnouncementPriority::factory()->create(['name' => 'urgent']),
            'sticky' => true,
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the announcement is high priority.
     */
    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'announcement_priority_id' => AnnouncementPriority::where('name', 'high')->first() ?? AnnouncementPriority::factory()->create(['name' => 'high']),
            'sticky' => $this->faker->boolean(60),
        ]);
    }

    /**
     * Indicate that the announcement is for emergency.
     */
    public function emergency(): static
    {
        return $this->state(fn (array $attributes) => [
            'announcement_type_id' => AnnouncementType::where('name', 'emergency')->first() ?? AnnouncementType::factory()->create(['name' => 'emergency']),
            'announcement_priority_id' => AnnouncementPriority::where('name', 'urgent')->first() ?? AnnouncementPriority::factory()->create(['name' => 'urgent']),
            'sticky' => true,
            'featured' => true,
            'requires_acknowledgment' => true,
        ]);
    }

    /**
     * Indicate that the announcement is for academic purposes.
     */
    public function academic(): static
    {
        return $this->state(fn (array $attributes) => [
            'announcement_type_id' => AnnouncementType::where('name', 'academic')->first() ?? AnnouncementType::factory()->create(['name' => 'academic']),
            'audience_type_id' => AudienceType::whereIn('name', ['students', 'parents', 'all'])->inRandomOrder()->first() ?? AudienceType::factory()->create(),
        ]);
    }

    /**
     * Indicate that the announcement is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the announcement is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'draft')->first() ?? ContentStatus::factory()->create(['name' => 'draft']),
        ]);
    }

    /**
     * Indicate that the announcement is pinned (sticky).
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes) => [
            'sticky' => true,
        ]);
    }

    /**
     * Indicate that the announcement is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }

    /**
     * Indicate that the announcement is sticky.
     */
    public function sticky(): static
    {
        return $this->state(fn (array $attributes) => [
            'sticky' => true,
        ]);
    }

    /**
     * Indicate that the announcement requires acknowledgment.
     */
    public function requiresAcknowledgment(): static
    {
        return $this->state(fn (array $attributes) => [
            'requires_acknowledgment' => true,
        ]);
    }

    /**
     * Indicate that the announcement is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the announcement has an expiry date.
     */
    public function withExpiry(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => $this->faker->dateTimeBetween('+1 week', '+2 months'),
        ]);
    }
}
