<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrEmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hr_can_create_employee_profiles_with_generated_ids(): void
    {
        $user = $this->userWithRole('hr_staff');
        $department = Department::query()->where('code', 'SALES')->firstOrFail();
        $position = Position::query()->where('code', 'SALES-ASSOC')->firstOrFail();

        $this->actingAs($user)->post(route('employees.store'), [
            'first_name' => 'Jamie',
            'last_name' => 'Rivera',
            'email' => 'jamie.rivera@example.test',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'employment_type' => 'full_time',
            'status' => 'active',
            'hired_at' => '2026-01-15',
            'basic_salary' => '18500.00',
        ])->assertRedirect();

        $employee = Employee::query()->where('email', 'jamie.rivera@example.test')->firstOrFail();

        $this->assertSame('EMP-'.str_pad((string) $employee->id, 5, '0', STR_PAD_LEFT), $employee->employee_number);
        $this->assertSame('18500.00', $employee->basic_salary);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'hr.employee_created',
            'subject_id' => $employee->id,
        ]);
    }

    public function test_hr_employee_form_shows_aligned_middle_name_and_technical_positions(): void
    {
        $hrUser = $this->userWithRole('hr_staff');

        $this->actingAs($hrUser)->get(route('employees.create'))
            ->assertOk()
            ->assertSee('Middle name')
            ->assertSee('Technician')
            ->assertSee('Installer')
            ->assertSee('Service fee per completed repair')
            ->assertSee('Technical Services');
    }

    public function test_hr_can_set_an_optional_service_fee_per_completed_repair(): void
    {
        $hrUser = $this->userWithRole('hr_staff');

        $this->actingAs($hrUser)->post(route('employees.store'), [
            'first_name' => 'Alex',
            'last_name' => 'Technician',
            'employment_type' => 'part_time',
            'status' => 'active',
            'basic_salary' => '0.00',
            'service_fee_per_completed_repair' => '1250.00',
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'first_name' => 'Alex',
            'last_name' => 'Technician',
            'employment_type' => 'part_time',
            'service_fee_per_completed_repair' => '1250.00',
        ]);
    }

    public function test_employee_manager_without_payroll_permission_cannot_set_service_fee(): void
    {
        $permission = Permission::query()->where('name', 'employees.manage')->firstOrFail();
        $role = Role::query()->create(['name' => 'employee_manager', 'label' => 'Employee Manager']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($user)->get(route('employees.create'))
            ->assertOk()
            ->assertDontSee('Basic salary')
            ->assertDontSee('Service fee per completed repair');

        $this->actingAs($user)->post(route('employees.store'), [
            'first_name' => 'Casey',
            'last_name' => 'Manager',
            'employment_type' => 'part_time',
            'status' => 'active',
            'basic_salary' => '99999.00',
            'service_fee_per_completed_repair' => '9999.00',
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'first_name' => 'Casey',
            'last_name' => 'Manager',
            'basic_salary' => '0.00',
            'service_fee_per_completed_repair' => null,
        ]);
    }

    public function test_employee_view_permission_does_not_expose_salary(): void
    {
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-90000',
            'first_name' => 'Taylor',
            'last_name' => 'Staff',
            'status' => 'active',
            'employment_type' => 'full_time',
            'basic_salary' => 90000,
        ]);

        $permission = Permission::query()->where('name', 'employees.view')->firstOrFail();
        $role = Role::query()->create(['name' => 'employee_viewer', 'label' => 'Employee Viewer']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($user)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Taylor Staff')
            ->assertDontSee('Basic salary')
            ->assertDontSee('₱90,000.00');

        $this->assertSame(90000.0, (float) $employee->fresh()->basic_salary);
    }

    public function test_hr_can_link_an_employee_account_assign_an_approver_and_set_workdays(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employeeUser = User::factory()->create();
        $managerUser = User::factory()->create();

        $this->actingAs($hrUser)->post(route('employees.store'), [
            'first_name' => 'Morgan',
            'last_name' => 'Lee',
            'email' => 'morgan.lee@example.test',
            'user_id' => $employeeUser->id,
            'manager_user_id' => $managerUser->id,
            'employment_type' => 'full_time',
            'status' => 'active',
            'basic_salary' => '18000.00',
            'work_schedules' => [
                1 => ['weekday' => 1, 'enabled' => '1', 'starts_at' => '09:00', 'ends_at' => '17:00', 'break_minutes' => 60],
                6 => ['weekday' => 6, 'enabled' => '1', 'starts_at' => '10:00', 'ends_at' => '16:00', 'break_minutes' => 30],
            ],
        ])->assertRedirect();

        $employee = Employee::query()->where('email', 'morgan.lee@example.test')->firstOrFail();
        $this->assertSame($employeeUser->id, $employee->user_id);
        $this->assertSame($managerUser->id, $employee->manager_user_id);
        $this->assertDatabaseHas('work_schedules', [
            'employee_id' => $employee->id,
            'weekday' => 1,
            'starts_at' => '09:00',
        ]);
        $this->assertDatabaseHas('work_schedules', [
            'employee_id' => $employee->id,
            'weekday' => 6,
            'starts_at' => '10:00',
        ]);
    }

    public function test_cashier_cannot_view_employee_profiles(): void
    {
        $this->actingAs($this->userWithRole('cashier'))
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
