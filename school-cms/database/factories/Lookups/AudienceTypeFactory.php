<?php

namespace Database\Factories\Lookups;

use App\Models\Lookups\AudienceType;
use Illuminate\Database\Eloquent\Factories\Factory;

class AudienceTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AudienceType::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->unique()->word,
            'display_name_en' => $this->faker->word,
            'display_name_dv' => $this->faker->word,
            'display_name_ar' => $this->faker->word,
        ];
    }
}
