<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\User;
use App\Models\Lookups\ActivityType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Activity>
 */
class ActivityFactory extends Factory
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
            'established_date' => $this->faker->optional(0.7)->date(),
            'meeting_schedule' => $this->faker->optional(0.6)->randomElement([
                'Weekly on Thursdays',
                'Bi-weekly meetings',
                'Monthly meetings',
                'As needed'
            ]),
            'contact_email' => $this->faker->optional(0.8)->safeEmail(),
            'contact_phone' => $this->faker->optional(0.6)->phoneNumber(),
            'author_id' => User::factory(),
            'activity_type_id' => ActivityType::where('name', 'club')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Activity $activity) {
            // Set multilingual content using HasTranslations trait
            $activity->setTranslation('title', 'en', $this->faker->company . ' ' . $this->faker->randomElement(['Club', 'Society']));
            $activity->setTranslation('title', 'dv', $this->faker->company . ' ' . $this->faker->randomElement(['ކްލަބް', 'ޖަމިއްޔާ']));
            $activity->setTranslation('title', 'ar', $this->faker->company . ' ' . $this->faker->randomElement(['نادي', 'جمعية']));
            
            $activity->setTranslation('description', 'en', $this->faker->paragraph);
            $activity->setTranslation('description', 'dv', $this->faker->paragraph);
            $activity->setTranslation('description', 'ar', $this->faker->paragraph);
            
            $activity->setTranslation('content', 'en', $this->faker->paragraphs(2, true));
            $activity->setTranslation('content', 'dv', $this->faker->paragraphs(2, true));
            $activity->setTranslation('content', 'ar', $this->faker->paragraphs(2, true));
            
            $activity->save();
        });
    }

    /**
     * Indicate that the activity is a club.
     */
    public function club(): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_type_id' => ActivityType::where('name', 'club')->first() ?? ActivityType::factory()->create(['name' => 'club']),
        ]);
    }

    /**
     * Indicate that the activity is a uniform body.
     */
    public function uniformBody(): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_type_id' => ActivityType::where('name', 'uniform_body')->first() ?? ActivityType::factory()->create(['name' => 'uniform_body']),
        ]);
    }

    /**
     * Indicate that the activity is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
        ]);
    }

    /**
     * Indicate that the activity is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'draft')->first() ?? ContentStatus::factory()->create(['name' => 'draft']),
        ]);
    }

    /**
     * Indicate that the activity is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the activity has complete contact information.
     */
    public function withContact(): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_email' => $this->faker->safeEmail(),
            'contact_phone' => $this->faker->phoneNumber(),
            'meeting_schedule' => 'Weekly on Thursdays at 3:00 PM',
        ]);
    }
}
