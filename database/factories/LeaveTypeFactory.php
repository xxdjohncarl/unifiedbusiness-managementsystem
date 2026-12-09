<?php

namespace Database\Factories;

use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveType>
 */
class LeaveTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('LV-####'),
            'name' => fake()->unique()->words(2, true),
            'days_per_year' => '0.00',
            'is_paid' => false,
            'is_active' => true,
        ];
    }
}
