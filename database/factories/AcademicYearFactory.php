<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->numerify('20##/20##'),
            'start_miti' => '2081-04-01',
            'end_miti' => '2082-03-30',
            'start_date' => '2024-07-16',
            'end_date' => '2025-07-15',
            'is_active' => false,
        ];
    }
}
