<?php

namespace Database\Factories;

use App\Models\ResourceRole;
use App\Models\User;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

class ResourceRoleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ResourceRole::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'resource_type' => Page::class,
            'resource_id' => Page::factory(),
            'resource_identifier' => $this->faker->slug,
            'role_type' => $this->faker->randomElement(['editor', 'viewer', 'admin']),
            'permissions' => [],
            'assigned_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'assigned_by' => User::factory(),
            'expires_at' => $this->faker->boolean(50) ? $this->faker->dateTimeBetween('now', '+1 year') : null,
        ];
    }
}
