<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_creation_records_opening_stock_as_a_movement(): void
    {
        $user = $this->userWithRole('administrator');

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'name' => 'USB-C Charger',
            'sku' => 'CHG-001',
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'purchase_price' => '250.00',
            'selling_price' => '450.00',
            'reorder_level' => '4',
            'initial_stock' => '8',
            'tracks_inventory' => '1',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'CHG-001')->firstOrFail();

        $this->assertSame('8.000', $product->stock_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'opening_balance',
            'quantity' => 8,
        ]);
    }

    public function test_product_form_accepts_typed_brand_specs_and_description(): void
    {
        $user = $this->userWithRole('administrator');

        $this->actingAs($user)
            ->get(route('inventory.products.create'))
            ->assertOk()
            ->assertSee('name="brand" type="text"', false)
            ->assertSee('list="product-brands"', false)
            ->assertSee('name="specifications"', false)
            ->assertSee('name="description"', false);

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'name' => 'Wireless Headphones',
            'brand' => 'Soundwave Audio',
            'specifications' => 'Bluetooth 5.3, 40-hour battery',
            'description' => 'Over-ear wireless headphones',
            'sku' => 'HEADPHONE-001',
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'purchase_price' => '1200.00',
            'selling_price' => '1800.00',
            'reorder_level' => '2',
            'initial_stock' => '0',
            'tracks_inventory' => '1',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'HEADPHONE-001')->firstOrFail();

        $this->assertSame('Soundwave Audio', $product->brand->name);
        $this->assertSame('Bluetooth 5.3, 40-hour battery', $product->specifications);
        $this->assertSame('Over-ear wireless headphones', $product->description);

        $this->actingAs($user)
            ->put(route('inventory.products.update', $product), [
                'name' => $product->name,
                'brand' => 'Soundwave Audio Plus',
                'specifications' => 'Bluetooth 5.4, 50-hour battery',
                'description' => 'Updated wireless headphones',
                'sku' => $product->sku,
                'unit_id' => $product->unit_id,
                'purchase_price' => '1200.00',
                'selling_price' => '1800.00',
                'reorder_level' => '2',
                'tracks_inventory' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('Soundwave Audio Plus', $product->brand->name);
        $this->assertSame('Bluetooth 5.4, 50-hour battery', $product->specifications);
        $this->assertSame('Updated wireless headphones', $product->description);

        $this->actingAs($user)
            ->get(route('inventory.products.show', $product))
            ->assertOk()
            ->assertSee('Bluetooth 5.4, 50-hour battery')
            ->assertSee('Updated wireless headphones')
            ->assertSee('Soundwave Audio Plus');
    }

    public function test_stock_adjustment_is_atomic_and_cannot_create_negative_stock(): void
    {
        $user = $this->userWithRole('administrator');
        $product = $this->productWithStock(2);

        $this->actingAs($user)->from(route('inventory.products.edit', $product))
            ->post(route('inventory.products.adjustments.store', $product), [
                'direction' => 'decrease',
                'quantity' => '3',
                'notes' => 'Damaged stock',
            ])
            ->assertRedirect(route('inventory.products.edit', $product))
            ->assertSessionHasErrors('quantity');

        $this->assertSame('2.000', $product->fresh()->stock_on_hand);
        $this->assertSame(1, InventoryMovement::query()->count());
    }

    public function test_stock_increase_updates_balance_and_writes_ledger_entry(): void
    {
        $user = $this->userWithRole('administrator');
        $product = $this->productWithStock(2);

        $this->actingAs($user)->post(route('inventory.products.adjustments.store', $product), [
            'direction' => 'increase',
            'quantity' => '1.500',
            'notes' => 'Cycle count correction',
        ])->assertRedirect();

        $this->assertSame('3.500', $product->fresh()->stock_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'adjustment',
            'quantity' => 1.5,
        ]);
    }

    public function test_inventory_table_filters_by_category_and_shows_stock_statuses(): void
    {
        $user = $this->userWithRole('administrator');
        $category = Category::query()->create(['name' => 'Chargers']);
        $unitId = Unit::query()->where('abbreviation', 'pc')->value('id');

        foreach ([
            ['SKU-IN-STOCK', 'Adapter', 5, 2],
            ['SKU-LOW-STOCK', 'USB cable', 1, 2],
            ['SKU-OUT-OF-STOCK', 'Wall plug', 0, 2],
        ] as [$sku, $name, $stock, $reorderLevel]) {
            Product::query()->create([
                'category_id' => $category->id,
                'unit_id' => $unitId,
                'sku' => $sku,
                'name' => $name,
                'purchase_price' => 100,
                'selling_price' => 150,
                'stock_on_hand' => $stock,
                'reorder_level' => $reorderLevel,
                'tracks_inventory' => true,
                'is_active' => true,
            ]);
        }

        Product::query()->create([
            'unit_id' => $unitId,
            'sku' => 'SKU-OTHER-CATEGORY',
            'name' => 'Other product',
            'purchase_price' => 100,
            'selling_price' => 150,
            'stock_on_hand' => 5,
            'reorder_level' => 2,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('inventory.products.index', ['category' => $category->id]))
            ->assertOk()
            ->assertSee('SKU-IN-STOCK')
            ->assertSee('SKU-LOW-STOCK')
            ->assertSee('SKU-OUT-OF-STOCK')
            ->assertSee('In Stock')
            ->assertSee('Low Stock')
            ->assertSee('Out of Stock')
            ->assertDontSee('SKU-OTHER-CATEGORY');

        $this->actingAs($user)
            ->get(route('inventory.products.index', ['category' => $category->id, 'stock' => 'out']))
            ->assertOk()
            ->assertSee('SKU-OUT-OF-STOCK')
            ->assertDontSee('SKU-LOW-STOCK');

        $outOfStockProduct = Product::query()->where('sku', 'SKU-OUT-OF-STOCK')->firstOrFail();
        $this->actingAs($user)
            ->get(route('inventory.products.show', $outOfStockProduct))
            ->assertOk()
            ->assertSee('Stock In / Out')
            ->assertSee('Out of Stock');
    }

    public function test_product_photo_upload_is_saved_and_shown_in_inventory(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('administrator');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/s8sAAAAASUVORK5CYII=');

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'name' => 'USB-C Charger',
            'sku' => 'CHG-PHOTO',
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'purchase_price' => '250.00',
            'selling_price' => '450.00',
            'reorder_level' => '4',
            'initial_stock' => '0',
            'tracks_inventory' => '1',
            'image' => UploadedFile::fake()->createWithContent('charger.png', $png),
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'CHG-PHOTO')->firstOrFail();

        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->actingAs($user)->get(route('inventory.products.index'))->assertSee($product->image_path);
    }

    public function test_product_can_be_deleted_only_when_stock_and_transaction_history_are_clear(): void
    {
        $user = $this->userWithRole('administrator');
        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => 'DELETE-ME',
            'name' => 'Unused item',
            'purchase_price' => 100,
            'selling_price' => 150,
            'stock_on_hand' => 0,
            'reorder_level' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('inventory.products.destroy', $product))
            ->assertRedirect(route('inventory.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        $usedProduct = $this->productWithStock(2);
        $this->actingAs($user)
            ->from(route('inventory.products.index'))
            ->delete(route('inventory.products.destroy', $usedProduct))
            ->assertRedirect(route('inventory.products.index'))
            ->assertSessionHasErrors('product');
        $this->assertDatabaseHas('products', ['id' => $usedProduct->id]);
    }

    public function test_cashier_can_view_inventory_but_cannot_create_products(): void
    {
        $user = $this->userWithRole('cashier');

        $this->actingAs($user)->get(route('inventory.products.index'))->assertOk();
        $this->actingAs($user)->get(route('inventory.products.create'))->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }

    private function productWithStock(float $quantity): Product
    {
        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => 'TEST-001',
            'name' => 'Test product',
            'purchase_price' => 100,
            'selling_price' => 150,
            'stock_on_hand' => 0,
            'reorder_level' => 1,
            'tracks_inventory' => true,
        ]);

        $product->stock_on_hand = $quantity;
        $product->save();
        InventoryMovement::query()->create([
            'product_id' => $product->id,
            'movement_type' => 'opening_balance',
            'quantity' => $quantity,
            'unit_cost' => 100,
            'notes' => 'Test opening balance',
        ]);

        return $product;
    }
}
