<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardForecastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_projects_sales_and_stockouts_from_recent_connected_activity(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $administrator = $this->userWithDashboardPermission();
        $this->createSale($administrator, 'FORECAST-001', 100, now()->subDays(27)->setTime(12, 0));
        $this->createSale($administrator, 'FORECAST-002', 200, now()->subDays(14)->setTime(12, 0));
        $this->createSale($administrator, 'FORECAST-003', 300, now()->subDay()->setTime(12, 0));
        $this->createSale($administrator, 'FORECAST-TODAY', 5000, now());
        $this->createSale($administrator, 'FORECAST-CANCELLED', 9000, now()->subDays(10), 'cancelled');

        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => 'FORECAST-STOCK-001',
            'name' => 'Forecast stock item',
            'purchase_price' => 50,
            'selling_price' => 100,
            'stock_on_hand' => 10,
            'reorder_level' => 2,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);
        $this->createMovement($product, 'sale', -7, now()->subDays(14));
        $this->createMovement($product, 'service_part', -7, now()->subDays(7));
        $this->createMovement($product, 'sale', -28, now()->subDays(29));
        $this->createMovement($product, 'sale', 100, now()->subDays(3));

        $this->actingAs($administrator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Predictive statistics')
            ->assertSee('₱150.00')
            ->assertSee('3 active sales days')
            ->assertSee('Projected stockouts')
            ->assertSee($product->sku)
            ->assertSee('~20');
    }

    public function test_dashboard_explains_when_sales_forecast_has_no_history(): void
    {
        $this->actingAs($this->userWithDashboardPermission())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sales forecast unavailable')
            ->assertDontSee('Projected sales next 7 days');
    }

    private function userWithDashboardPermission(): User
    {
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    private function createSale(
        User $cashier,
        string $saleNumber,
        float $total,
        DateTimeInterface $completedAt,
        string $status = 'completed',
    ): Sale {
        return Sale::query()->create([
            'sale_number' => $saleNumber,
            'cashier_id' => $cashier->id,
            'status' => $status,
            'subtotal' => $total,
            'total' => $total,
            'payment_status' => 'paid',
            'completed_at' => $completedAt,
        ]);
    }

    private function createMovement(
        Product $product,
        string $movementType,
        float $quantity,
        DateTimeInterface $createdAt,
    ): void {
        $movement = InventoryMovement::query()->create([
            'product_id' => $product->id,
            'movement_type' => $movementType,
            'quantity' => $quantity,
            'unit_cost' => 50,
        ]);
        $movement->created_at = $createdAt;
        $movement->save();
    }
}
