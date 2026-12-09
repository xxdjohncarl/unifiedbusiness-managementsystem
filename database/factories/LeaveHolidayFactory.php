<?php

namespace Database\Factories;

use App\Models\LeaveHoliday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveHoliday>
 */
class LeaveHolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'holiday_date' => fake()->unique()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'name' => fake()->word(),
        ];
    }
}
