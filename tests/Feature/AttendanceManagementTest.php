<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hr_can_record_and_update_one_daily_attendance_row(): void
    {
        $user = $this->userWithRole('hr_staff');
        $employee = $this->employee();
        $date = now()->subDay()->toDateString();

        $this->actingAs($user)->get(route('attendance.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('attendance-'.$employee->id, false)
            ->assertSee('name="time_in"', false);

        $this->actingAs($user)->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'time_in' => '09:00',
            'time_out' => '17:00',
            'break_minutes' => 60,
            'late_minutes' => 15,
            'overtime_minutes' => 0,
            'status' => 'late',
            'notes' => 'Traffic delay',
        ])->assertRedirect(route('attendance.index', ['date' => $date]));

        $this->actingAs($user)->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'time_in' => '22:00',
            'time_out' => '06:00',
            'break_minutes' => 30,
            'late_minutes' => 0,
            'overtime_minutes' => 60,
            'status' => 'present',
            'notes' => 'Overnight stock count',
        ])->assertRedirect(route('attendance.index', ['date' => $date]));

        $this->assertSame(1, Attendance::query()->count());
        $record = Attendance::query()->firstOrFail();
        $this->assertSame('22:00', $record->time_in->format('H:i'));
        $this->assertSame($date, $record->time_in->toDateString());
        $this->assertSame('06:00', $record->time_out->format('H:i'));
        $this->assertSame(Carbon::parse($date)->addDay()->toDateString(), $record->time_out->toDateString());
        $this->assertSame('present', $record->status);
    }

    public function test_attendance_cannot_be_recorded_for_a_future_date(): void
    {
        $user = $this->userWithRole('hr_staff');
        $employee = $this->employee();

        $this->actingAs($user)->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => now()->addDay()->toDateString(),
            'time_in' => '09:00',
            'time_out' => '17:00',
            'break_minutes' => 60,
            'late_minutes' => 0,
            'overtime_minutes' => 0,
            'status' => 'present',
        ])->assertSessionHasErrors('attendance_date');

        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_user_with_view_only_attendance_permission_cannot_submit_records(): void
    {
        $permission = Permission::query()->where('name', 'attendance.view')->firstOrFail();
        $role = Role::query()->create(['name' => 'attendance_viewer', 'label' => 'Attendance Viewer']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $employee = $this->employee();
        $date = now()->toDateString();

        $user->roles()->attach($role);
        Attendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'time_in' => Carbon::parse($date.' 09:00'),
            'status' => 'present',
        ]);

        $this->actingAs($user)->get(route('attendance.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('Alex Worker')
            ->assertDontSee('name="time_in"', false);
        $this->actingAs($user)->post(route('attendance.store'), [])->assertForbidden();
    }

    private function employee(): Employee
    {
        return Employee::query()->create([
            'employee_number' => 'EMP-10001',
            'first_name' => 'Alex',
            'last_name' => 'Worker',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
