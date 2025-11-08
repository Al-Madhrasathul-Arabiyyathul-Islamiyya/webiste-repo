<?php

namespace Database\Factories;

use App\Models\Mediable;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

class MediableFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Mediable::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'media_id' => Media::factory(),
            'mediable_id' => Page::factory(),
            'mediable_type' => Page::class,
            'collection' => $this->faker->word,
            'sort_order' => $this->faker->numberBetween(1, 10),
        ];
    }
}
