<?php

namespace Database\Factories;

use App\Models\News;
use App\Models\User;
use App\Models\Lookups\NewsCategory;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\News>
 */
class NewsFactory extends Factory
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
            'tags' => $this->faker->words(3), // Array of tags
            'featured' => false,
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(),
            'author_id' => User::factory(),
            'view_count' => $this->faker->numberBetween(0, 1000),
            'share_count' => $this->faker->numberBetween(0, 50),
            'news_category_id' => function () {
                $category = NewsCategory::where('name', 'general')->first() 
                    ?? NewsCategory::firstOrCreate(
                        ['name' => 'general'],
                        ['display_name_en' => 'General', 'display_name_dv' => 'ޢާންމު', 'display_name_ar' => 'عام']
                    );
                return $category->id;
            },
            'content_status_id' => function () {
                $status = ContentStatus::where('name', 'published')->first() 
                    ?? ContentStatus::firstOrCreate(
                        ['name' => 'published'],
                        ['display_name_en' => 'Published', 'display_name_dv' => 'ޕަބްލިޝް', 'display_name_ar' => 'منشور']
                    );
                return $status->id;
            },
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (News $news) {
            // Set multilingual content using HasTranslations trait
            $news->setTranslation('title', 'en', $this->faker->sentence);
            $news->setTranslation('title', 'dv', 'ހަބަރު - ' . $this->faker->words(3, true));
            $news->setTranslation('title', 'ar', 'أخبار - ' . $this->faker->words(3, true));
            
            $news->setTranslation('content', 'en', $this->faker->paragraphs(3, true));
            $news->setTranslation('content', 'dv', 'ހަބަރުގެ ތަފްސީލް - ' . $this->faker->paragraph);
            $news->setTranslation('content', 'ar', 'تفاصيل الخبر - ' . $this->faker->paragraph);
            
            $news->setTranslation('excerpt', 'en', $this->faker->paragraph);
            $news->setTranslation('excerpt', 'dv', 'މުހިއްމު ނަކުދު - ' . $this->faker->sentence);
            $news->setTranslation('excerpt', 'ar', 'ملخص - ' . $this->faker->sentence);
            
            $news->save();
        });
    }

    /**
     * Indicate that the news is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => $this->faker->dateTimeThisYear(),
        ]);
    }

    /**
     * Indicate that the news is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => function () {
                $status = ContentStatus::where('name', 'draft')->first() 
                    ?? ContentStatus::firstOrCreate(
                        ['name' => 'draft'],
                        ['display_name_en' => 'Draft', 'display_name_dv' => 'ޑްރާފްޓް', 'display_name_ar' => 'مسودة']
                    );
                return $status->id;
            },
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the news is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the news has been posted to social media.
     */
    public function socialPosted(): static
    {
        return $this->state(fn (array $attributes) => [
            //
        ]);
    }
}
