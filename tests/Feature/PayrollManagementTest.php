<?php

namespace Tests\Feature;

use App\Models\CashAdvance;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayrollManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hr_can_generate_semi_monthly_payroll_and_view_actual_analytics(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employee = Employee::factory()->create(['basic_salary' => '30000.01']);
        Employee::factory()->create(['status' => 'terminated', 'basic_salary' => '90000.00']);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-02-01',
            'ends_on' => '2026-02-15',
            'pay_date' => '2026-02-15',
        ])->assertRedirect();

        $firstPeriod = PayrollPeriod::query()->whereDate('starts_on', '2026-02-01')->firstOrFail();
        $firstPayroll = Payroll::query()
            ->where('payroll_period_id', $firstPeriod->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $this->assertSame('15000.00', $firstPayroll->basic_pay);
        $this->assertSame('15000.00', $firstPayroll->gross_pay);
        $this->assertSame('1728.75', $firstPayroll->deductions);
        $this->assertSame('13271.25', $firstPayroll->net_pay);
        $this->assertSame('1990.00', $firstPayroll->employer_contributions);
        $this->assertSame('draft', $firstPeriod->status);
        $this->assertSame(1, $firstPeriod->payrolls()->count());
        $this->assertDatabaseHas('payroll_details', [
            'payroll_id' => $firstPayroll->id,
            'component_type' => 'statutory_deduction',
            'description' => 'SSS employee contribution',
            'amount' => '750.00',
        ]);
        $this->assertDatabaseHas('payroll_details', [
            'payroll_id' => $firstPayroll->id,
            'component_type' => 'income_tax',
            'amount' => '503.75',
        ]);
        $this->assertDatabaseHas('payroll_details', [
            'payroll_id' => $firstPayroll->id,
            'component_type' => 'employer_contribution',
            'description' => 'SSS employer compensation contribution',
            'amount' => '15.00',
        ]);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-02-16',
            'ends_on' => '2026-02-28',
        ])->assertRedirect();

        $secondPeriod = PayrollPeriod::query()->whereDate('starts_on', '2026-02-16')->firstOrFail();
        $secondPayroll = Payroll::query()->where('payroll_period_id', $secondPeriod->id)->firstOrFail();
        $this->assertSame('15000.01', $secondPayroll->basic_pay);

        $this->actingAs($hrUser)
            ->get(route('payroll.index', ['year' => 2026]))
            ->assertOk()
            ->assertSee('₱30,000.01')
            ->assertSee('Payroll analytics by period')
            ->assertSee('Employer contributions')
            ->assertSee('₱3,980.00')
            ->assertSee('SSS, PhilHealth, Pag-IBIG, and semi-monthly withholding tax are calculated automatically');
    }

    public function test_hr_can_calculate_payroll_apply_advance_installment_and_record_paid_net_pay(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employee = Employee::factory()->create(['basic_salary' => '30000.00']);

        $this->actingAs($hrUser)->post(route('payroll.advances.store'), [
            'employee_id' => $employee->id,
            'amount' => '3000.00',
            'reason' => 'Emergency assistance',
        ])->assertRedirect();

        $advance = CashAdvance::query()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('approved', $advance->status);
        $this->assertSame('3000.00', $advance->balance);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-03-01',
            'ends_on' => '2026-03-15',
        ])->assertRedirect();

        $period = PayrollPeriod::query()->whereDate('starts_on', '2026-03-01')->firstOrFail();
        $payroll = Payroll::query()->where('payroll_period_id', $period->id)->firstOrFail();

        $this->actingAs($hrUser)->put(route('payroll.update', $payroll), [
            'overtime_pay' => '1000.00',
            'holiday_pay' => '500.00',
            'allowances' => '250.00',
            'manual_deductions' => '100.00',
            'advance_repayments' => [$advance->id => '500.00'],
        ])->assertRedirect();

        $payroll->refresh();
        $this->assertSame('16750.00', $payroll->gross_pay);
        $this->assertSame('2591.25', $payroll->deductions);
        $this->assertSame('14158.75', $payroll->net_pay);
        $this->assertSame('1990.00', $payroll->employer_contributions);

        $this->actingAs($hrUser)->post(route('payroll.paid', $payroll))->assertRedirect();

        $this->assertSame('paid', $payroll->fresh()->payment_status);
        $this->assertSame('paid', $period->fresh()->status);
        $this->assertSame('2500.00', $advance->fresh()->balance);
        $this->assertSame('approved', $advance->fresh()->status);
        $this->assertDatabaseHas('cash_advance_repayments', [
            'cash_advance_id' => $advance->id,
            'payroll_id' => $payroll->id,
            'amount' => '500.00',
        ]);

        $this->actingAs($hrUser)
            ->from(route('payroll.index'))
            ->post(route('payroll.paid', $payroll))
            ->assertRedirect(route('payroll.index'))
            ->assertSessionHasErrors('payroll');

        $this->assertDatabaseCount('cash_advance_repayments', 1);
        $this->assertSame('2500.00', $advance->fresh()->balance);

        $this->actingAs($hrUser)
            ->get(route('payroll.index', ['year' => 2026, 'period_id' => $period->id]))
            ->assertOk()
            ->assertSee('₱14,158.75')
            ->assertSee('₱2,500.00');
    }

    public function test_payroll_rejects_invalid_cutoffs_and_deductions_above_gross_pay(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employee = Employee::factory()->create(['basic_salary' => '2000.00']);

        $this->actingAs($hrUser)
            ->from(route('payroll.index'))
            ->post(route('payroll.periods.store'), [
                'starts_on' => '2026-03-02',
                'ends_on' => '2026-03-16',
            ])
            ->assertRedirect(route('payroll.index'))
            ->assertSessionHasErrors('starts_on');

        $this->assertDatabaseCount('payroll_periods', 0);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-03-01',
            'ends_on' => '2026-03-15',
        ])->assertRedirect();

        $payroll = Payroll::query()->where('employee_id', $employee->id)->firstOrFail();
        $detailsBeforeInvalidUpdate = $payroll->details()->count();
        $advance = CashAdvance::query()->create([
            'employee_id' => $employee->id,
            'amount' => '500.00',
            'balance' => '500.00',
            'reason' => 'Emergency',
            'status' => 'approved',
            'approved_by' => $hrUser->id,
            'approved_at' => now(),
        ]);

        $this->actingAs($hrUser)
            ->from(route('payroll.edit', $payroll))
            ->put(route('payroll.update', $payroll), [
                'overtime_pay' => '0',
                'holiday_pay' => '0',
                'allowances' => '0',
                'manual_deductions' => '1000.01',
                'advance_repayments' => [$advance->id => '0'],
            ])
            ->assertRedirect(route('payroll.edit', $payroll))
            ->assertSessionHasErrors('manual_deductions');

        $this->assertSame('730.00', $payroll->fresh()->net_pay);
        $this->assertSame($detailsBeforeInvalidUpdate, $payroll->details()->count());
        $this->assertSame('500.00', $advance->fresh()->balance);

        $this->actingAs($hrUser)
            ->from(route('payroll.edit', $payroll))
            ->put(route('payroll.update', $payroll), [
                'overtime_pay' => '0',
                'holiday_pay' => '0',
                'allowances' => '0',
                'manual_deductions' => '0',
                'advance_repayments' => [$advance->id => '500.01'],
            ])
            ->assertRedirect(route('payroll.edit', $payroll))
            ->assertSessionHasErrors("advance_repayments.{$advance->id}");

        $this->assertSame('500.00', $advance->fresh()->balance);
    }

    public function test_statutory_contributions_apply_salary_floors_and_caps_and_tax_uses_taxable_pay(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $regularEmployee = Employee::factory()->create(['basic_salary' => '30000.01']);
        $lowSalaryEmployee = Employee::factory()->create(['basic_salary' => '1500.00']);
        $middleSalaryEmployee = Employee::factory()->create(['basic_salary' => '40000.00']);
        $highSalaryEmployee = Employee::factory()->create(['basic_salary' => '150000.00']);
        $higherSalaryEmployee = Employee::factory()->create(['basic_salary' => '200000.00']);
        $topBracketEmployee = Employee::factory()->create(['basic_salary' => '700000.00']);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-04-01',
            'ends_on' => '2026-04-15',
        ])->assertRedirect();

        $period = PayrollPeriod::query()->whereDate('starts_on', '2026-04-01')->firstOrFail();
        $regularPayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $regularEmployee->id)
            ->firstOrFail();
        $lowPayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $lowSalaryEmployee->id)
            ->firstOrFail();
        $middlePayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $middleSalaryEmployee->id)
            ->firstOrFail();
        $highPayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $highSalaryEmployee->id)
            ->firstOrFail();
        $higherPayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $higherSalaryEmployee->id)
            ->firstOrFail();
        $topBracketPayroll = Payroll::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $topBracketEmployee->id)
            ->firstOrFail();

        $this->assertSame('375.00', $regularPayroll->details()->where('description', 'PhilHealth employee contribution')->firstOrFail()->amount);
        $this->assertSame('100.00', $regularPayroll->details()->where('description', 'Pag-IBIG employee contribution')->firstOrFail()->amount);
        $this->assertSame('503.75', $regularPayroll->details()->where('component_type', 'income_tax')->firstOrFail()->amount);
        $this->assertSame('1990.00', $regularPayroll->employer_contributions);

        $this->assertSame('125.00', $lowPayroll->details()->where('description', 'SSS employee contribution')->firstOrFail()->amount);
        $this->assertSame('125.00', $lowPayroll->details()->where('description', 'PhilHealth employee contribution')->firstOrFail()->amount);
        $this->assertSame('7.50', $lowPayroll->details()->where('description', 'Pag-IBIG employee contribution')->firstOrFail()->amount);
        $this->assertDatabaseMissing('payroll_details', [
            'payroll_id' => $lowPayroll->id,
            'component_type' => 'income_tax',
        ]);

        $this->assertSame('1309.17', $middlePayroll->details()->where('component_type', 'income_tax')->firstOrFail()->amount);
        $this->assertSame('875.00', $highPayroll->details()->where('description', 'SSS employee contribution')->firstOrFail()->amount);
        $this->assertSame('1250.00', $highPayroll->details()->where('description', 'PhilHealth employee contribution')->firstOrFail()->amount);
        $this->assertSame('100.00', $highPayroll->details()->where('description', 'Pag-IBIG employee contribution')->firstOrFail()->amount);
        $this->assertSame('14131.25', $highPayroll->details()->where('component_type', 'income_tax')->firstOrFail()->amount);
        $this->assertSame('3115.00', $highPayroll->employer_contributions);
        $this->assertSame('21103.33', $higherPayroll->details()->where('component_type', 'income_tax')->firstOrFail()->amount);
        $this->assertSame('96825.42', $topBracketPayroll->details()->where('component_type', 'income_tax')->firstOrFail()->amount);
    }

    public function test_payroll_period_is_rejected_when_statutory_deductions_exceed_cutoff_pay(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        Employee::factory()->create(['basic_salary' => '100.00']);

        $this->actingAs($hrUser)
            ->from(route('payroll.index'))
            ->post(route('payroll.periods.store'), [
                'starts_on' => '2026-06-01',
                'ends_on' => '2026-06-15',
            ])
            ->assertRedirect(route('payroll.index'))
            ->assertSessionHasErrors('starts_on');

        $this->assertDatabaseCount('payroll_periods', 0);
        $this->assertDatabaseCount('payroll', 0);
    }

    public function test_legacy_unpaid_payroll_must_be_recalculated_before_payment(): void
    {
        $hrUser = $this->userWithRole('hr_staff');
        $employee = Employee::factory()->create(['basic_salary' => '30000.00']);

        $this->actingAs($hrUser)->post(route('payroll.periods.store'), [
            'starts_on' => '2026-05-01',
            'ends_on' => '2026-05-15',
        ])->assertRedirect();

        $payroll = Payroll::query()->where('employee_id', $employee->id)->firstOrFail();
        $payroll->details()->delete();
        $payroll->update([
            'deductions' => '0.00',
            'net_pay' => $payroll->gross_pay,
            'employer_contributions' => '0.00',
        ]);

        $this->actingAs($hrUser)
            ->get(route('payroll.edit', $payroll))
            ->assertOk()
            ->assertSee('Recalculate this payroll before paying it.');

        $this->actingAs($hrUser)
            ->from(route('payroll.edit', $payroll))
            ->post(route('payroll.paid', $payroll))
            ->assertRedirect(route('payroll.edit', $payroll))
            ->assertSessionHasErrors('payroll');
        $this->assertSame('unpaid', $payroll->fresh()->payment_status);

        $this->actingAs($hrUser)->put(route('payroll.update', $payroll), [
            'overtime_pay' => '0.00',
            'holiday_pay' => '0.00',
            'allowances' => '0.00',
            'manual_deductions' => '0.00',
        ])->assertRedirect();

        $this->actingAs($hrUser)->post(route('payroll.paid', $payroll))->assertRedirect();
        $this->assertSame('paid', $payroll->fresh()->payment_status);
        $this->assertSame('1990.00', $payroll->fresh()->employer_contributions);
    }

    public function test_non_payroll_user_cannot_view_or_change_payroll(): void
    {
        $cashier = $this->userWithRole('cashier');
        $employee = Employee::factory()->create();

        $this->actingAs($cashier)->get(route('payroll.index'))->assertForbidden();

        $this->actingAs($cashier)->post(route('payroll.advances.store'), [
            'employee_id' => $employee->id,
            'amount' => '1000.00',
            'reason' => 'Emergency',
        ])->assertForbidden();

        $this->assertDatabaseCount('cash_advances', 0);
    }

    public function test_payroll_foreign_key_repair_preserves_related_constraints_and_indexes(): void
    {
        $advanceForeignKeys = collect(Schema::getForeignKeys('cash_advances'))
            ->keyBy(fn (array $foreignKey): string => $foreignKey['columns'][0]);
        $detailForeignKeys = collect(Schema::getForeignKeys('payroll_details'))
            ->keyBy(fn (array $foreignKey): string => $foreignKey['columns'][0]);
        $detailIndexes = collect(Schema::getIndexes('payroll_details'))
            ->pluck('columns')
            ->all();

        $this->assertSame('employees', $advanceForeignKeys['employee_id']['foreign_table']);
        $this->assertSame('payroll', $advanceForeignKeys['payroll_id']['foreign_table']);
        $this->assertSame('users', $advanceForeignKeys['approved_by']['foreign_table']);
        $this->assertSame('payroll', $detailForeignKeys['payroll_id']['foreign_table']);
        $this->assertContains(['payroll_id', 'component_type'], $detailIndexes);
        $this->assertContains('employer_contributions', Schema::getColumnListing('payroll'));
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
