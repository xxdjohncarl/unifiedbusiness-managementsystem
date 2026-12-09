<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_report_summarizes_completed_sales_in_the_selected_period(): void
    {
        $reportUser = $this->userWithRole('hr_staff');
        $cashier = $this->userWithRole('cashier');
        $firstSale = $this->sale($cashier, 'RPT-001', 100, 'completed', '2026-03-10 10:00:00');
        $secondSale = $this->sale($cashier, 'RPT-002', 50, 'completed', '2026-03-10 12:00:00');
        $this->sale($cashier, 'RPT-003', 900, 'voided', '2026-03-10 13:00:00');
        Payment::query()->create([
            'sale_id' => $firstSale->id,
            'method' => 'cash',
            'amount' => 100,
            'status' => 'completed',
            'paid_at' => '2026-03-10 10:00:00',
        ]);
        Payment::query()->create([
            'sale_id' => $secondSale->id,
            'method' => 'card',
            'amount' => 50,
            'status' => 'completed',
            'paid_at' => '2026-03-10 12:00:00',
        ]);
        SaleItem::query()->create([
            'sale_id' => $firstSale->id,
            'item_type' => 'product',
            'description' => 'Test product',
            'quantity' => 2,
            'unit_price' => 50,
            'unit_cost' => 25,
            'discount_amount' => 0,
            'line_total' => 100,
        ]);

        $this->actingAs($reportUser)->get(route('reports.sales', [
            'from' => '2026-03-01',
            'to' => '2026-03-31',
        ]))
            ->assertOk()
            ->assertSee('₱150.00')
            ->assertSee('Test product')
            ->assertSee('Cash')
            ->assertSee('Card')
            ->assertDontSee('₱1,050.00');
    }

    public function test_user_without_report_permission_cannot_view_sales_report(): void
    {
        $this->actingAs($this->userWithRole('cashier'))
            ->get(route('reports.sales'))
            ->assertForbidden();
    }

    public function test_report_rejects_a_start_date_after_the_end_date(): void
    {
        $this->actingAs($this->userWithRole('hr_staff'))
            ->get(route('reports.sales', [
                'from' => '2026-03-02',
                'to' => '2026-03-01',
            ]))
            ->assertSessionHasErrors('from');
    }

    private function sale(User $cashier, string $number, int $total, string $status, string $completedAt): Sale
    {
        return Sale::query()->create([
            'sale_number' => $number,
            'cashier_id' => $cashier->id,
            'status' => $status,
            'subtotal' => $total,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => $total,
            'payment_status' => 'paid',
            'completed_at' => $completedAt,
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
