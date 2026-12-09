<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSchedule>
 */
class WorkScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'weekday' => 1,
            'starts_at' => '09:00:00',
            'ends_at' => '17:00:00',
            'break_minutes' => 60,
            'effective_from' => now()->toDateString(),
            'effective_until' => null,
        ];
    }
}
