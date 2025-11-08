<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fakeName = fake()->name();
        
        return [
            'name' => [
                'en' => $fakeName,
                'dv' => fake()->name(), // Dhivehi name
                'ar' => fake()->name(), // Arabic name
            ],
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'designation' => [
                'en' => fake()->jobTitle(),
                'dv' => fake()->jobTitle(),
                'ar' => fake()->jobTitle(),
            ],
            'is_active' => fake()->boolean(90), // 90% chance of being active
            'phone' => fake()->optional(0.7)->phoneNumber(),
            'avatar' => fake()->optional(0.3)->imageUrl(200, 200, 'people'),
            'google_id' => fake()->optional(0.1)->numerify('##########'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
