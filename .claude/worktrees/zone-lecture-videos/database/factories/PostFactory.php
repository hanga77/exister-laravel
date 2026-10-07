<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(5),
            'excerpt' => fake()->sentence(12),
            'body' => fake()->paragraphs(4, true),
            'type' => \App\Enums\PostType::News,
            'published_at' => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }

    public function announcement(): static
    {
        return $this->state(['type' => \App\Enums\PostType::Announcement]);
    }
}
