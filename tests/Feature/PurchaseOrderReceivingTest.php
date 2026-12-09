<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderReceivingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_receipts_can_be_recorded_partially_then_close_the_order(): void
    {
        $administrator = $this->userWithRole('administrator');
        $supplier = $this->supplier();
        $product = $this->productWithStock(2);

        $this->actingAs($administrator)->post(route('purchasing.orders.store'), [
            'supplier_id' => $supplier->id,
            'expected_at' => today()->addDays(3)->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => '3', 'unit_cost' => '120.50'],
            ],
        ])->assertRedirect(route('purchasing.orders.show', PurchaseOrder::query()->first()));

        $order = PurchaseOrder::query()->with('items')->firstOrFail();
        $item = $order->items->firstOrFail();
        $this->assertSame('ordered', $order->status);
        $this->assertSame('361.50', $order->total);
        $this->assertSame('2.000', $product->fresh()->stock_on_hand);

        $this->actingAs($administrator)->get(route('purchasing.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Receive goods');

        $this->actingAs($administrator)->post(route('purchasing.orders.receipts.store', $order), [
            'received' => [$item->id => '1'],
            'notes' => 'First delivery.',
        ])->assertRedirect(route('purchasing.orders.show', $order));

        $this->assertSame('partially_received', $order->fresh()->status);
        $this->assertSame('3.000', $product->fresh()->stock_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'purchase_receipt',
            'quantity' => 1,
        ]);

        $this->actingAs($administrator)->post(route('purchasing.orders.receipts.store', $order), [
            'received' => [$item->id => '2'],
        ])->assertRedirect(route('purchasing.orders.show', $order));

        $this->assertSame('received', $order->fresh()->status);
        $this->assertSame('5.000', $product->fresh()->stock_on_hand);
        $this->assertDatabaseCount('purchase_receipts', 2);
        $this->assertDatabaseCount('purchase_receipt_items', 2);
        $this->assertSame(3, InventoryMovement::query()->count());
    }

    public function test_receiving_more_than_the_remaining_quantity_changes_nothing(): void
    {
        $administrator = $this->userWithRole('administrator');
        $supplier = $this->supplier();
        $product = $this->productWithStock(2);
        $order = $this->createOrder($administrator, $supplier, $product, 2);
        $item = PurchaseOrderItem::query()->where('purchase_order_id', $order->id)->firstOrFail();

        $this->actingAs($administrator)->from(route('purchasing.orders.show', $order))
            ->post(route('purchasing.orders.receipts.store', $order), [
                'received' => [$item->id => '2.001'],
            ])->assertRedirect(route('purchasing.orders.show', $order))
            ->assertSessionHasErrors([
                "received.{$item->id}" => 'The received quantity cannot exceed the remaining quantity.',
            ]);

        $this->assertSame('ordered', $order->fresh()->status);
        $this->assertSame('2.000', $product->fresh()->stock_on_hand);
        $this->assertDatabaseCount('purchase_receipts', 0);
        $this->assertSame(1, InventoryMovement::query()->count());
    }

    public function test_cashier_cannot_manage_purchase_orders_or_suppliers(): void
    {
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($cashier)->get(route('purchasing.orders.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('purchasing.suppliers.store'), [
            'name' => 'Unapproved supplier',
            'payment_terms_days' => 0,
        ])->assertForbidden();
    }

    public function test_supplier_can_be_created_with_an_generated_code(): void
    {
        $administrator = $this->userWithRole('administrator');

        $this->actingAs($administrator)->post(route('purchasing.suppliers.store'), [
            'name' => 'Example Parts Supply',
            'email' => 'orders@example.test',
            'payment_terms_days' => 30,
        ])->assertRedirect(route('purchasing.suppliers.index'));

        $supplier = Supplier::query()->firstOrFail();
        $this->assertStringStartsWith('SUP-', $supplier->supplier_code);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'purchasing.supplier_created',
            'subject_id' => $supplier->id,
        ]);
    }

    public function test_purchase_order_and_supplier_pages_render_for_authorized_staff(): void
    {
        $administrator = $this->userWithRole('administrator');
        $supplier = $this->supplier();
        $product = $this->productWithStock(2);

        $this->actingAs($administrator)->get(route('purchasing.suppliers.index'))
            ->assertOk()
            ->assertSee($supplier->supplier_code)
            ->assertSee('Add supplier');

        $this->actingAs($administrator)->get(route('purchasing.orders.create'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Create purchase order');
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }

    private function supplier(): Supplier
    {
        return Supplier::query()->create([
            'supplier_code' => 'SUP-TEST-001',
            'name' => 'Test Supplier',
            'is_active' => true,
        ]);
    }

    private function productWithStock(float $quantity): Product
    {
        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => 'RECV-001',
            'name' => 'Receiving test product',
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
            'notes' => 'Test opening stock.',
        ]);

        return $product;
    }

    private function createOrder(User $user, Supplier $supplier, Product $product, int $quantity): PurchaseOrder
    {
        $this->actingAs($user)->post(route('purchasing.orders.store'), [
            'supplier_id' => $supplier->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => (string) $quantity, 'unit_cost' => '100'],
            ],
        ])->assertRedirect();

        return PurchaseOrder::query()->firstOrFail();
    }
}
