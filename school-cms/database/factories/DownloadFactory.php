<?php

namespace Database\Factories;

use App\Models\Download;
use App\Models\User;
use App\Models\Lookups\DownloadCategory;
use App\Models\Lookups\DownloadFileType;
use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Download>
 */
class DownloadFactory extends Factory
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
            'file_size' => $this->faker->numberBetween(100, 10000), // KB
            'file_url' => $this->faker->url(),
            'requires_login' => $this->faker->boolean(60), // 60% require login
            'featured' => $this->faker->boolean(15), // 15% chance of being featured
            'author_id' => User::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(),
            'download_count' => $this->faker->numberBetween(0, 200),
            'version' => $this->faker->optional(0.7)->randomElement(['1.0', '1.1', '2.0', '2.1']),
            'expiry_date' => $this->faker->optional(0.3)->dateTimeBetween('+1 month', '+2 years'),
            'download_category_id' => DownloadCategory::where('name', 'academic')->first()?->id ?? 1,
            'download_file_type_id' => DownloadFileType::where('name', 'pdf')->first()?->id ?? 1,
            'content_status_id' => ContentStatus::where('name', 'published')->first()?->id ?? 1,
        ];
    }

    /**
     * Configure the model factory after making the model instance.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Download $download) {
            // Set multilingual content using HasTranslations trait
            $download->setTranslation('title', 'en', $this->faker->sentence);
            $download->setTranslation('title', 'dv', 'ފައިލް - ' . $this->faker->word);
            $download->setTranslation('title', 'ar', 'ملف - ' . $this->faker->word);
            
            $download->setTranslation('description', 'en', $this->faker->paragraph);
            $download->setTranslation('description', 'dv', 'ފައިލުގެ ތަފްޞީލް - ' . $this->faker->sentence);
            $download->setTranslation('description', 'ar', 'وصف الملف - ' . $this->faker->sentence);
            
            $download->save();
        });
    }

    /**
     * Indicate that the download is for HR documents.
     */
    public function hr(): static
    {
        return $this->state(fn (array $attributes) => [
            'download_category_id' => DownloadCategory::where('name', 'hr')->first() ?? DownloadCategory::factory()->create(['name' => 'hr']),
            'requires_login' => true,
        ]);
    }

    /**
     * Indicate that the download is for academic documents.
     */
    public function academic(): static
    {
        return $this->state(fn (array $attributes) => [
            'download_category_id' => DownloadCategory::where('name', 'academic')->first() ?? DownloadCategory::factory()->create(['name' => 'academic']),
            'requires_login' => false,
        ]);
    }

    /**
     * Indicate that the download is a form.
     */
    public function administration(): static
    {
        return $this->state(fn (array $attributes) => [
            'download_category_id' => DownloadCategory::where('name', 'administration')->first() ?? DownloadCategory::factory()->create(['name' => 'administration']),
            'download_file_type_id' => DownloadFileType::whereIn('name', ['pdf', 'doc', 'docx'])->inRandomOrder()->first() ?? DownloadFileType::factory()->create(),
            'requires_login' => true,
        ]);
    }

    /**
     * Indicate that the download is a policy document.
     */

    /**
     * Indicate that the download is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'published')->first() ?? ContentStatus::factory()->create(['name' => 'published']),
            'published_at' => $this->faker->dateTimeThisYear(),
        ]);
    }

    /**
     * Indicate that the download is draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_status_id' => ContentStatus::where('name', 'draft')->first() ?? ContentStatus::factory()->create(['name' => 'draft']),
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the download is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the download has an expiry date.
     */
    public function withExpiry(): static
    {
        return $this->state(fn (array $attributes) => [
            'expiry_date' => $this->faker->dateTimeBetween('+1 month', '+1 year'),
        ]);
    }
}
