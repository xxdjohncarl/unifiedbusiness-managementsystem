<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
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
            'leave_type_id' => LeaveType::factory(),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->toDateString(),
            'requested_days' => '1.00',
            'requested_days_by_year' => [now()->year => 1],
            'reason' => fake()->sentence(),
            'status' => 'pending_manager',
        ];
    }
}
