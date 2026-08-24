<?php

namespace Database\Factories;

use App\Models\Center;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'subtitle' => fake()->sentence(6),
            'description' => fake()->paragraphs(3, true),
            'status' => \App\Enums\ProjectStatus::Ongoing,
            'goal_amount' => fake()->numberBetween(500_000, 5_000_000),
            'is_published' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Project $project) {
            if ($project->centers()->count() === 0) {
                $project->centers()->attach(Center::factory()->create());
            }
        });
    }
}
