<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointOfSaleCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cashier_can_complete_sale_and_receive_cash_change(): void
    {
        $cashier = $this->userWithRole('cashier');
        $product = $this->productWithStock(5);

        $this->actingAs($cashier)->post(route('sales.store'), [
            'payment_method' => 'cash',
            'amount_tendered' => '350.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => '2'],
            ],
        ])->assertRedirect(route('sales.show', Sale::query()->first()));

        $sale = Sale::query()->with(['items', 'payments'])->firstOrFail();
        $this->actingAs($cashier)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('VAT (12% included)')
            ->assertSee('₱267.86')
            ->assertSee('₱32.14')
            ->assertSee('₱50.00');

        $this->assertSame('267.86', $sale->subtotal);
        $this->assertSame('32.14', $sale->tax_amount);
        $this->assertSame('300.00', $sale->total);
        $this->assertSame('350.00', $sale->tendered_amount);
        $this->assertSame('50.00', $sale->change_amount);
        $this->assertSame('POS-'.now()->format('Ymd').'-'.str_pad((string) $sale->id, 8, '0', STR_PAD_LEFT), $sale->sale_number);
        $this->assertSame(1, $sale->items->count());
        $this->assertSame(1, $sale->payments->count());
        $this->assertSame('paid', $sale->payment_status);
        $this->assertSame('3.000', $product->fresh()->stock_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'sale',
            'quantity' => -2,
            'reference_type' => Sale::class,
            'reference_id' => $sale->id,
        ]);
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'method' => 'cash',
            'amount' => 300,
            'received_by' => $cashier->id,
        ]);
    }

    public function test_cashier_can_open_checkout_with_active_products(): void
    {
        $cashier = $this->userWithRole('cashier');
        $product = $this->productWithStock(5);

        $this->actingAs($cashier)->get(route('sales.create'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('VAT (12% included)')
            ->assertSee('Complete sale');
    }

    public function test_checkout_failure_does_not_partially_save_sale_or_reduce_stock(): void
    {
        $cashier = $this->userWithRole('cashier');
        $availableProduct = $this->productWithStock(5, 'POS-001');
        $shortProduct = $this->productWithStock(0.5, 'POS-002');

        $this->actingAs($cashier)->from(route('sales.create'))->post(route('sales.store'), [
            'payment_method' => 'cash',
            'amount_tendered' => '300.00',
            'items' => [
                ['product_id' => $availableProduct->id, 'quantity' => '2'],
                ['product_id' => $shortProduct->id, 'quantity' => '1'],
            ],
        ])->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('items.1.quantity');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, SaleItem::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('5.000', $availableProduct->fresh()->stock_on_hand);
        $this->assertSame('0.500', $shortProduct->fresh()->stock_on_hand);
        $this->assertSame(2, InventoryMovement::query()->count());
    }

    public function test_non_cash_payment_cannot_record_more_than_the_sale_total(): void
    {
        $cashier = $this->userWithRole('cashier');
        $product = $this->productWithStock(5);

        $this->actingAs($cashier)->from(route('sales.create'))->post(route('sales.store'), [
            'payment_method' => 'card',
            'reference_number' => 'AUTH-123',
            'amount_tendered' => '151.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => '1'],
            ],
        ])->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('amount_tendered');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame('5.000', $product->fresh()->stock_on_hand);
    }

    public function test_technician_cannot_access_pos_checkout(): void
    {
        $technician = $this->userWithRole('technician');

        $this->actingAs($technician)->get(route('sales.create'))->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }

    private function productWithStock(float $quantity, string $sku = 'POS-TEST'): Product
    {
        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => $sku,
            'name' => 'POS test product',
            'purchase_price' => 100,
            'selling_price' => 150,
            'stock_on_hand' => $quantity,
            'reorder_level' => 1,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        InventoryMovement::query()->create([
            'product_id' => $product->id,
            'movement_type' => 'opening_balance',
            'quantity' => $quantity,
            'unit_cost' => 100,
            'notes' => 'Test stock.',
        ]);

        return $product;
    }
}
