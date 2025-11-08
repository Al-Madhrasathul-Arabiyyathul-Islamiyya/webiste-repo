<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\User;
use App\Models\Lookups\PageContentType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Page>
 */
class PageFactory extends Factory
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
            'featured' => $this->faker->boolean(20), // 20% chance of being featured
            'author_id' => User::factory(),
            'page_content_type_id' => PageContentType::where('name', 'general')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Page $page) {
            // Set multilingual content using HasTranslations trait
            $pageTypes = ['About Us', 'History', 'Vision & Mission', 'Academic Programs', 'Contact Information', 'Governance'];
            $pageType = $this->faker->randomElement($pageTypes);
            
            $page->setTranslation('title', 'en', $pageType);
            $page->setTranslation('title', 'dv', 'ސަފްޙާ - ' . $this->faker->word);
            $page->setTranslation('title', 'ar', 'صفحة - ' . $this->faker->word);
            
            $page->setTranslation('content', 'en', $this->faker->paragraphs(5, true));
            $page->setTranslation('content', 'dv', 'ސަފްޙާއަށް ބެލޭ ތަފްސީލް - ' . $this->faker->paragraph);
            $page->setTranslation('content', 'ar', 'محتوى الصفحة - ' . $this->faker->paragraph);
            
            $page->setTranslation('excerpt', 'en', $this->faker->paragraph);
            $page->setTranslation('excerpt', 'dv', 'ކުރު ޚިލާސާ - ' . $this->faker->sentence);
            $page->setTranslation('excerpt', 'ar', 'مقتطف - ' . $this->faker->sentence);
            
            $page->save();
        });
    }

    /**
     * Indicate that the page is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
        ]);
    }

    /**
     * Indicate that the page is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the page is institutional.
     */
    public function institutional(): static
    {
        return $this->state(fn (array $attributes) => [
            'page_content_type_id' => PageContentType::where('name', 'institutional')->first() ?? PageContentType::factory()->create(['name' => 'institutional']),
            'featured' => true,
        ]);
    }
}
