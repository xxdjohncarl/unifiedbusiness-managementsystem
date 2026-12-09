<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveHoliday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login_before_accessing_leave_requests(): void
    {
        $this->get(route('leave.index'))->assertRedirect(route('login'));
    }

    public function test_hr_can_view_leave_configuration_panels(): void
    {
        $this->actingAs($this->userWithRole('hr_staff'))
            ->get(route('leave.index'))
            ->assertOk()
            ->assertSee('Leave types')
            ->assertSee('Reference days')
            ->assertSee('Configure leave balance')
            ->assertSee('Public holidays');
    }

    public function test_employee_request_uses_scheduled_days_and_requires_manager_then_hr_approval(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $hrUser = $this->userWithRole('hr_staff');
        $employee = $this->employeeWithWeekdaySchedule($employeeUser, $manager);
        $leaveType = LeaveType::factory()->create(['name' => 'Personal leave']);
        $balance = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '2.00',
        ]);
        LeaveHoliday::query()->create([
            'holiday_date' => '2026-12-09',
            'name' => 'Company holiday',
        ]);
        $reason = "<script>alert('xss')</script>";

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-09',
            'reason' => $reason,
        ])->assertRedirect(route('leave.index'));

        $leaveRequest = LeaveRequest::query()->firstOrFail();
        $this->assertSame('pending_manager', $leaveRequest->status);
        $this->assertSame('2.00', $leaveRequest->requested_days);
        $this->assertSame([2026 => 2], $leaveRequest->requested_days_by_year);

        $this->actingAs($manager)->get(route('leave.index'))
            ->assertOk()
            ->assertSee('Team leave requests')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee($reason, false);

        $this->actingAs($manager)->post(route('leave.requests.manager-review', $leaveRequest), [
            'decision' => 'approve',
        ])->assertRedirect(route('leave.index'));

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'pending_hr',
            'manager_reviewed_by' => $manager->id,
        ]);

        $this->actingAs($hrUser)->post(route('leave.requests.hr-review', $leaveRequest), [
            'decision' => 'approve',
        ])->assertRedirect(route('leave.index'));

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'approved',
            'hr_reviewed_by' => $hrUser->id,
        ]);
        $this->assertSame('2.00', $balance->fresh()->used_days);
        $this->assertDatabaseHas('activity_logs', ['action' => 'hr.leave_requested']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'hr.leave_manager_approved']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'hr.leave_approved']);
    }

    public function test_employee_cannot_request_leave_without_an_employee_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $employeeUser->id,
            'manager_user_id' => $manager->id,
        ]);
        $leaveType = LeaveType::factory()->create();
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '5.00',
        ]);

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-07',
            'reason' => 'Personal appointment',
        ])->assertSessionHasErrors('starts_on');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_request_cannot_exceed_366_calendar_days(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        Employee::factory()->create(['user_id' => $employeeUser->id]);
        $leaveType = LeaveType::factory()->create();

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-01-02',
            'reason' => 'Extended leave',
        ])->assertSessionHasErrors([
            'ends_on' => 'A single leave request cannot exceed 366 calendar days.',
        ]);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_request_crossing_new_year_uses_each_years_balance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $hrUser = $this->userWithRole('hr_staff');
        $employee = $this->employeeWithWeekdaySchedule($employeeUser, $manager);
        $leaveType = LeaveType::factory()->create();
        $currentYearBalance = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '1.00',
        ]);
        $nextYearBalance = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2027,
            'allocated_days' => '2.00',
        ]);

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-31',
            'ends_on' => '2027-01-04',
            'reason' => 'New year leave',
        ])->assertRedirect(route('leave.index'));

        $leaveRequest = LeaveRequest::query()->firstOrFail();
        $this->assertSame([2026 => 1, 2027 => 2], $leaveRequest->requested_days_by_year);

        $this->actingAs($manager)->post(route('leave.requests.manager-review', $leaveRequest), [
            'decision' => 'approve',
        ])->assertRedirect(route('leave.index'));
        $this->actingAs($hrUser)->post(route('leave.requests.hr-review', $leaveRequest), [
            'decision' => 'approve',
        ])->assertRedirect(route('leave.index'));

        $this->assertSame('1.00', $currentYearBalance->fresh()->used_days);
        $this->assertSame('2.00', $nextYearBalance->fresh()->used_days);
    }

    public function test_pending_requests_reserve_balance_against_other_requests(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $employee = $this->employeeWithWeekdaySchedule($employeeUser, $manager);
        $leaveType = LeaveType::factory()->create();
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '2.00',
        ]);

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-08',
            'reason' => 'First request',
        ])->assertRedirect(route('leave.index'));

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-09',
            'ends_on' => '2026-12-10',
            'reason' => 'Second request',
        ])->assertSessionHasErrors('leave_type_id');

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_only_the_assigned_manager_can_review_a_request(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $otherUser = User::factory()->create();
        $employee = $this->employeeWithWeekdaySchedule($employeeUser, $manager);
        $leaveType = LeaveType::factory()->create();
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '3.00',
        ]);

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-07',
            'reason' => 'Personal appointment',
        ])->assertRedirect(route('leave.index'));

        $leaveRequest = LeaveRequest::query()->firstOrFail();

        $this->actingAs($otherUser)->post(route('leave.requests.manager-review', $leaveRequest), [
            'decision' => 'approve',
        ])->assertForbidden();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'pending_manager',
            'manager_reviewed_by' => null,
        ]);
    }

    public function test_manager_must_give_a_reason_to_reject_a_request(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        $employeeUser = $this->userWithRole('cashier');
        $manager = User::factory()->create();
        $employee = $this->employeeWithWeekdaySchedule($employeeUser, $manager);
        $leaveType = LeaveType::factory()->create();
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '3.00',
        ]);

        $this->actingAs($employeeUser)->post(route('leave.requests.store'), [
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-07',
            'reason' => 'Personal appointment',
        ])->assertRedirect(route('leave.index'));

        $leaveRequest = LeaveRequest::query()->firstOrFail();

        $this->actingAs($manager)->post(route('leave.requests.manager-review', $leaveRequest), [
            'decision' => 'reject',
        ])->assertSessionHasErrors('review_notes');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'pending_manager',
            'manager_reviewed_by' => null,
        ]);
    }

    public function test_non_hr_user_cannot_change_leave_configuration(): void
    {
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($cashier)->post(route('leave.types.store'), [
            'code' => 'PERSONAL',
            'name' => 'Personal leave',
            'days_per_year' => '0.00',
            'is_paid' => '0',
        ])->assertForbidden();

        $this->assertDatabaseCount('leave_types', 0);
    }

    public function test_hr_can_configure_leave_types_balances_and_company_holidays(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employee = Employee::factory()->create();

        $this->actingAs($hrUser)->post(route('leave.types.store'), [
            'code' => 'personal',
            'name' => 'Personal leave',
            'days_per_year' => '0.00',
            'is_paid' => '0',
        ])->assertRedirect(route('leave.index'));

        $leaveType = LeaveType::query()->where('code', 'PERSONAL')->firstOrFail();
        $this->assertFalse($leaveType->is_paid);
        $this->assertSame('0.00', $leaveType->days_per_year);

        $this->actingAs($hrUser)->post(route('leave.balances.store'), [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '8.50',
        ])->assertRedirect(route('leave.index'));

        $this->assertDatabaseHas('leave_balances', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => '8.50',
        ]);

        $this->actingAs($hrUser)->post(route('leave.holidays.store'), [
            'holiday_date' => '2026-12-25',
            'name' => 'Christmas Day',
        ])->assertRedirect(route('leave.index'));

        $holiday = LeaveHoliday::query()->firstOrFail();
        $this->assertSame('2026-12-25', $holiday->holiday_date->toDateString());

        $this->actingAs($hrUser)->delete(route('leave.holidays.destroy', $holiday))
            ->assertRedirect(route('leave.index'));

        $this->assertDatabaseMissing('leave_holidays', ['id' => $holiday->id]);
    }

    private function employeeWithWeekdaySchedule(User $user, User $manager): Employee
    {
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'manager_user_id' => $manager->id,
        ]);

        foreach (range(1, 5) as $weekday) {
            $employee->workSchedules()->create([
                'weekday' => $weekday,
                'starts_at' => '09:00:00',
                'ends_at' => '17:00:00',
                'break_minutes' => 60,
                'effective_from' => '2026-01-01',
            ]);
        }

        return $employee;
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
