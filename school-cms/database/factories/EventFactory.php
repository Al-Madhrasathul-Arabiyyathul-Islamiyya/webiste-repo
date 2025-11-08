<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use App\Models\Lookups\EventStatus;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('-1 month', '+3 months');
        $endDate = $this->faker->dateTimeBetween($startDate, $startDate->format('Y-m-d H:i:s').' +4 hours');

        return [
            'slug' => $this->faker->slug,
            'is_featured' => $this->faker->boolean(30), // 30% chance of being featured
            'event_start' => $startDate,
            'event_end' => $endDate,
            'venue' => $this->faker->randomElement([
                'Main Auditorium',
                'Sports Ground',
                'Conference Room A',
                'Library Hall',
                'Cafeteria',
                'Outdoor Pavilion'
            ]),
            'is_all_day' => $this->faker->boolean(20),
            'author_id' => User::factory(),
            'published_at' => now(),
            'event_status_id' => EventStatus::where('name', 'upcoming')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Event $event) {
            // Set multilingual content using HasTranslations trait
            $eventTypes = ['Assembly', 'Competition', 'Cultural Show', 'Sports Day', 'Academic Conference', 'Workshop'];
            $eventType = $this->faker->randomElement($eventTypes);
            
            $event->setTranslation('title', 'en', $eventType . ' - ' . $this->faker->catchPhrase);
            $event->setTranslation('title', 'dv', 'ޙާއްޞަ ފަށްފެސް - ' . $this->faker->word);
            $event->setTranslation('title', 'ar', 'حدث مدرسي - ' . $this->faker->word);
            
            $event->setTranslation('description', 'en', $this->faker->paragraph);
            $event->setTranslation('description', 'dv', 'ހާއްސަ ޕްރޮގްރާމެއްގެ ތަފްސީލް - ' . $this->faker->sentence);
            $event->setTranslation('description', 'ar', 'تفاصيل الحدث المدرسي - ' . $this->faker->sentence);
            
            $event->setTranslation('content', 'en', $this->faker->paragraphs(2, true));
            $event->setTranslation('content', 'dv', 'ޕްރޮގްރާމުގެ ވިސްތަރު ތަފްސީލު - ' . $this->faker->paragraph);
            $event->setTranslation('content', 'ar', 'محتوى تفصيلي للحدث - ' . $this->faker->paragraph);
            
            $event->save();
        });
    }

    /**
     * Indicate that the event is academic.
     */
    public function academic(): static
    {
        return $this->state(fn (array $attributes) => [
            'venue' => 'Main Auditorium',
            'event_status_id' => EventStatus::where('name', 'upcoming')->first() ?? EventStatus::factory()->create(['name' => 'upcoming']),
        ]);
    }

    /**
     * Indicate that the event is a sports event.
     */
    public function sports(): static
    {
        return $this->state(fn (array $attributes) => [
            'venue' => 'Sports Ground',
            'event_status_id' => EventStatus::where('name', 'upcoming')->first() ?? EventStatus::factory()->create(['name' => 'upcoming']),
        ]);
    }

    /**
     * Indicate that the event is cultural.
     */
    public function cultural(): static
    {
        return $this->state(fn (array $attributes) => [
            'venue' => $this->faker->randomElement(['Main Auditorium', 'Outdoor Pavilion']),
            'event_status_id' => EventStatus::where('name', 'upcoming')->first() ?? EventStatus::factory()->create(['name' => 'upcoming']),
        ]);
    }

    /**
     * Indicate that the event is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => $this->faker->dateTimeThisYear(),
        ]);
    }

    /**
     * Indicate that the event is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the event is all-day.
     */
    public function allDay(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_all_day' => true,
            'event_start' => $this->faker->dateTimeBetween('+1 day', '+3 months')->setTime(0, 0),
            'event_end' => $this->faker->dateTimeBetween('+1 day', '+3 months')->setTime(23, 59),
        ]);
    }

    /**
     * Indicate that the event has been posted to social media.
     */
    public function socialPosted(): static
    {
        return $this->state(fn (array $attributes) => [
            //
        ]);
    }

    /**
     * Indicate that the event is upcoming.
     */
    public function upcoming(): static
    {
        $startDate = $this->faker->dateTimeBetween('+1 day', '+3 months');
        return $this->state(fn (array $attributes) => [
            'event_start' => $startDate,
            'event_end' => $this->faker->dateTimeBetween($startDate, $startDate->format('Y-m-d H:i:s').' +6 hours'),
            'event_status_id' => EventStatus::where('name', 'upcoming')->first() ?? EventStatus::factory()->create(['name' => 'upcoming']),
        ]);
    }

    /**
     * Indicate that the event is past.
     */
    public function past(): static
    {
        $startDate = $this->faker->dateTimeBetween('-3 months', '-1 day');
        return $this->state(fn (array $attributes) => [
            'event_start' => $startDate,
            'event_end' => $this->faker->dateTimeBetween($startDate, $startDate->format('Y-m-d H:i:s').' +6 hours'),
            'event_status_id' => EventStatus::where('name', 'completed')->first() ?? EventStatus::factory()->create(['name' => 'completed']),
        ]);
    }
}
