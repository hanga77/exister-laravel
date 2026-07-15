<?php

namespace Database\Factories;

use App\Models\DonorGalleryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonorGalleryImage>
 */
class DonorGalleryImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'caption' => fake()->sentence(6),
        ];
    }
}
