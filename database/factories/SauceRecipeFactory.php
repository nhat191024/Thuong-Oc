<?php

namespace Database\Factories;

use App\Models\SauceRecipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SauceRecipe>
 */
class SauceRecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'video_url' => null,
        ];
    }

    public function withYoutubeVideo(): static
    {
        return $this->state(fn (): array => ['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    }
}
