<?php

namespace Database\Factories;

use App\Models\Keyword;
use App\Models\News; // Import the News model
use Illuminate\Database\Eloquent\Factories\Factory;

class KeywordFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Keyword::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $news = News::factory()->create(); // Create a News instance

        return [
            'content_id' => $news->id,
            'content_type' => News::class,
            'language' => $this->faker->randomElement(['en', 'dv', 'ar']),
            'keyword' => $this->faker->word,
        ];
    }
}