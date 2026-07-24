<?php

namespace Database\Factories;

use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement(['A', 'B', 'C', 'D', 'E']),
            'capacity' => $this->faker->optional()->numberBetween(20, 60),
        ];
    }
}
