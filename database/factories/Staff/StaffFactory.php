<?php

namespace Database\Factories\Staff;

use App\Models\Staff\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffFactory extends Factory
{
    protected $model = Staff::class;

    public function definition(): array
    {
        return [
            'type' => 'teaching',
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->numerify('98########'),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'position' => $this->faker->randomElement([
                'Primary Teacher', 'Secondary Teacher', 'Subject Teacher',
            ]),
            'employment_type' => $this->faker->randomElement(['full_time', 'part_time', 'contract']),
            'status' => $this->faker->randomElement(['active', 'pending']),
        ];
    }

    public function teaching(): static
    {
        return $this->state(fn(array $attrs) => [
            'type' => 'teaching',
        ]);
    }

    public function nonTeaching(): static
    {
        return $this->state(fn(array $attrs) => [
            'type' => 'non_teaching',
            'position' => $this->faker->randomElement([
                'Accountant', 'Librarian', 'IT Support', 'Driver',
            ]),
        ]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Staff $staff) {
            if (empty($staff->employee_code)) {
                $prefix = $staff->type === 'teaching' ? 'TCH' : 'EMP';
                $staff->update([
                    'employee_code' => $prefix . '-' . now()->year . '-' . str_pad($staff->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }
}
