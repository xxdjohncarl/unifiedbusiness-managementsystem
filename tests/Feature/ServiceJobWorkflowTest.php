<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\InventoryMovement;
use App\Models\Position;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\ServiceAssignment;
use App\Models\ServiceJob;
use App\Models\ServiceJobUpdate;
use App\Models\ServicePartUsed;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceJobWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cashier_can_intake_and_assign_a_job_for_technician_work(): void
    {
        $cashier = $this->userWithRole('cashier');
        $technician = $this->userWithRole('technician');
        $customer = $this->customer();
        $product = $this->productWithStock(5);

        $this->actingAs($cashier)->post(route('services.store'), [
            'customer_id' => $customer->id,
            'device_type' => 'Laptop',
            'device_brand' => 'Acme',
            'device_model' => 'Book 14',
            'serial_number' => 'SN-14001',
            'reported_problem' => 'Device will not power on.',
            'requested_service' => 'Diagnose and repair power issue.',
            'service_price' => '250.00',
        ])->assertRedirect();

        $job = ServiceJob::query()->firstOrFail();
        $this->assertSame('pending', $job->status);
        $this->assertSame('unpaid', $job->payment_status);
        $this->assertDatabaseHas('service_job_updates', [
            'service_job_id' => $job->id,
            'status' => 'pending',
        ]);

        $this->actingAs($cashier)->get(route('services.show', $job))
            ->assertOk()
            ->assertSee($job->job_number)
            ->assertSee('Device will not power on.');

        $this->actingAs($cashier)->post(route('services.assignments.store', $job), [
            'assignee' => 'user:'.$technician->id,
            'notes' => 'Please diagnose first.',
        ])->assertRedirect();

        $this->assertDatabaseHas('service_assignments', [
            'service_job_id' => $job->id,
            'technician_id' => $technician->id,
            'ended_at' => null,
        ]);

        $this->actingAs($technician)->post(route('services.updates.store', $job), [
            'status' => 'in_progress',
            'notes' => 'Initial diagnosis complete.',
        ])->assertRedirect();

        $this->actingAs($technician)->post(route('services.parts.store', $job), [
            'product_id' => $product->id,
            'quantity' => '1.5',
            'notes' => 'Replacement power module.',
        ])->assertRedirect();

        $this->assertSame('in_progress', $job->fresh()->status);
        $this->assertSame('3.500', $product->fresh()->stock_on_hand);
        $this->assertDatabaseHas('service_parts_used', [
            'service_job_id' => $job->id,
            'product_id' => $product->id,
            'quantity' => 1.5,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'service_part',
            'quantity' => -1.5,
            'reference_type' => ServiceJob::class,
            'reference_id' => $job->id,
        ]);
        $this->assertSame(4, ServiceJobUpdate::query()->where('service_job_id', $job->id)->count());

        $this->actingAs($technician)->post(route('services.updates.store', $job), [
            'status' => 'completed',
            'notes' => 'Repair complete and tested.',
        ])->assertRedirect();

        $this->assertSame('completed', $job->fresh()->status);
        $this->assertNotNull($job->fresh()->completed_at);
    }

    public function test_cashier_can_assign_an_employee_with_the_technician_position(): void
    {
        $cashier = $this->userWithRole('cashier');
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-TECH-001',
            'first_name' => 'Morgan',
            'last_name' => 'Technician',
            'position_id' => Position::query()->where('code', 'TECHNICIAN')->value('id'),
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);
        $job = $this->serviceJob($this->customer());

        $this->actingAs($cashier)->get(route('services.show', $job))
            ->assertOk()
            ->assertSee('<option value="" disabled selected hidden>Choose technician</option>', false)
            ->assertSee($employee->fullName());

        $this->actingAs($cashier)->post(route('services.assignments.store', $job), [
            'assignee' => 'employee:'.$employee->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('service_assignments', [
            'service_job_id' => $job->id,
            'technician_id' => null,
            'employee_id' => $employee->id,
            'ended_at' => null,
        ]);

        $this->actingAs($cashier)->get(route('services.show', $job))
            ->assertOk()
            ->assertSee($employee->fullName())
            ->assertSee('Link an active Technician user account');
    }

    public function test_technician_cannot_view_an_unassigned_service_job(): void
    {
        $technician = $this->userWithRole('technician');
        $job = $this->serviceJob($this->customer());

        $this->actingAs($technician)->get(route('services.show', $job))->assertForbidden();
    }

    public function test_completed_service_job_cannot_be_reopened(): void
    {
        $cashier = $this->userWithRole('cashier');
        $technician = $this->userWithRole('technician');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);
        ServiceAssignment::query()->create([
            'service_job_id' => $job->id,
            'technician_id' => $technician->id,
            'assigned_by' => $cashier->id,
            'assigned_at' => now(),
        ]);
        $updateCount = ServiceJobUpdate::query()->count();

        $this->actingAs($technician)->from(route('services.show', $job))
            ->post(route('services.updates.store', $job), [
                'status' => 'in_progress',
                'notes' => 'Attempted reopen.',
            ])->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'status' => 'The service job cannot move from its current status to the selected status.',
            ]);

        $this->assertSame('completed', $job->fresh()->status);
        $this->assertSame($updateCount, ServiceJobUpdate::query()->count());
    }

    public function test_insufficient_parts_stock_does_not_create_usage_or_movement(): void
    {
        $cashier = $this->userWithRole('cashier');
        $technician = $this->userWithRole('technician');
        $job = $this->serviceJob($this->customer());
        $product = $this->productWithStock(0.5);
        ServiceAssignment::query()->create([
            'service_job_id' => $job->id,
            'technician_id' => $technician->id,
            'assigned_by' => $cashier->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($technician)->from(route('services.show', $job))
            ->post(route('services.parts.store', $job), [
                'product_id' => $product->id,
                'quantity' => '1',
                'notes' => 'Attempted part usage.',
            ])->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'quantity' => 'There is not enough stock to record these parts.',
            ]);

        $this->assertSame('0.500', $product->fresh()->stock_on_hand);
        $this->assertSame(0, ServicePartUsed::query()->count());
        $this->assertSame(1, InventoryMovement::query()->count());
    }

    public function test_cashier_can_bill_service_and_used_parts_then_release_the_device(): void
    {
        $cashier = $this->userWithRole('cashier');
        $technician = $this->userWithRole('technician');
        $job = $this->serviceJob($this->customer());
        $product = $this->productWithStock(5);
        ServiceAssignment::query()->create([
            'service_job_id' => $job->id,
            'technician_id' => $technician->id,
            'assigned_by' => $cashier->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($technician)->post(route('services.updates.store', $job), [
            'status' => 'in_progress',
            'notes' => 'Repair started.',
        ])->assertRedirect();
        $this->actingAs($technician)->post(route('services.parts.store', $job), [
            'product_id' => $product->id,
            'quantity' => '1.5',
            'notes' => 'Replacement power module.',
        ])->assertRedirect();
        $this->actingAs($technician)->post(route('services.updates.store', $job), [
            'status' => 'completed',
            'notes' => 'Repair complete.',
        ])->assertRedirect();

        $this->actingAs($cashier)->get(route('services.show', $job))
            ->assertOk()
            ->assertSee('Bill &amp; release device', false)
            ->assertSee('VAT (12% included)')
            ->assertSee('₱49.55')
            ->assertSee('₱462.50');

        $this->actingAs($cashier)->post(route('services.bill', $job), [
            'payment_method' => 'cash',
            'amount_tendered' => '500.00',
        ])->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertStringStartsWith('SVC-', $sale->sale_number);
        $this->assertSame('412.95', $sale->subtotal);
        $this->assertSame('49.55', $sale->tax_amount);
        $this->assertSame('462.50', $sale->total);
        $this->assertSame('37.50', $sale->change_amount);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'item_type' => 'service',
            'description' => 'Service fee - '.$job->job_number,
            'line_total' => 200,
        ]);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'item_type' => 'product',
            'product_id' => $product->id,
            'quantity' => 1.5,
            'unit_price' => 175,
            'line_total' => 262.5,
        ]);
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'method' => 'cash',
            'amount' => 462.5,
            'status' => 'completed',
        ]);
        $this->assertSame('released', $job->fresh()->status);
        $this->assertSame('paid', $job->fresh()->payment_status);
        $this->assertSame($sale->id, $job->fresh()->sale_id);
        $this->assertNotNull($job->fresh()->released_at);
        $this->assertSame('3.500', $product->fresh()->stock_on_hand);
        $this->assertSame(2, InventoryMovement::query()->count());
        $this->actingAs($cashier)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('VAT (12% included)')
            ->assertSee('₱49.55')
            ->assertSee('₱37.50')
            ->assertSee('Service fee - '.$job->job_number)
            ->assertSee($product->name);
        $this->actingAs($cashier)->get(route('services.show', $job))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('View receipt');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'services.job_billed',
            'subject_id' => $job->id,
        ]);
    }

    public function test_cashier_cannot_bill_a_service_job_before_completion(): void
    {
        $cashier = $this->userWithRole('cashier');
        $job = $this->serviceJob($this->customer());

        $this->actingAs($cashier)->from(route('services.show', $job))
            ->post(route('services.bill', $job), [
                'payment_method' => 'cash',
                'amount_tendered' => '200.00',
            ])->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'billing' => 'Only completed, unpaid service jobs can be billed.',
            ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('unpaid', $job->fresh()->payment_status);
    }

    public function test_cashier_cannot_complete_service_billing_with_insufficient_tendered_amount(): void
    {
        $cashier = $this->userWithRole('cashier');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($cashier)->from(route('services.show', $job))
            ->post(route('services.bill', $job), [
                'payment_method' => 'cash',
                'amount_tendered' => '199.99',
            ])->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'amount_tendered' => 'The amount tendered must cover the service job total.',
            ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame('completed', $job->fresh()->status);
        $this->assertSame('unpaid', $job->fresh()->payment_status);
    }

    public function test_technician_cannot_bill_a_completed_service_job(): void
    {
        $technician = $this->userWithRole('technician');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($technician)->post(route('services.bill', $job), [
            'payment_method' => 'cash',
            'amount_tendered' => '200.00',
        ])->assertForbidden();

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame('unpaid', $job->fresh()->payment_status);
    }

    public function test_cashier_cannot_bill_the_same_service_job_twice(): void
    {
        $cashier = $this->userWithRole('cashier');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);
        $payment = [
            'payment_method' => 'cash',
            'amount_tendered' => '200.00',
        ];

        $this->actingAs($cashier)->post(route('services.bill', $job), $payment)->assertRedirect();
        $this->from(route('services.show', $job))->post(route('services.bill', $job), $payment)
            ->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'billing' => 'Only completed, unpaid service jobs can be billed.',
            ]);

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('released', $job->fresh()->status);
    }

    public function test_cashier_can_record_non_cash_payment_for_a_service_job(): void
    {
        $cashier = $this->userWithRole('cashier');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($cashier)->post(route('services.bill', $job), [
            'payment_method' => 'mobile_wallet',
            'amount_tendered' => '200.00',
            'reference_number' => 'MW-REF-2026-01',
        ])->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'method' => 'mobile_wallet',
            'amount' => 200,
            'reference_number' => 'MW-REF-2026-01',
            'status' => 'completed',
        ]);
        $this->assertSame('released', $job->fresh()->status);
    }

    public function test_non_cash_service_billing_requires_a_payment_reference(): void
    {
        $cashier = $this->userWithRole('cashier');
        $job = $this->serviceJob($this->customer());
        $job->update(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($cashier)->from(route('services.show', $job))
            ->post(route('services.bill', $job), [
                'payment_method' => 'card',
                'amount_tendered' => '200.00',
            ])->assertRedirect(route('services.show', $job))
            ->assertSessionHasErrors([
                'reference_number' => 'The reference number field is required.',
            ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cashier_can_create_a_customer_with_a_generated_number(): void
    {
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($cashier)->post(route('customers.store'), [
            'name' => 'Jordan Customer',
            'email' => 'jordan@example.test',
            'phone' => '555-0134',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::query()->firstOrFail();
        $this->assertStringStartsWith('CUS-', $customer->customer_number);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'customers.created',
            'subject_id' => $customer->id,
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }

    private function customer(): Customer
    {
        return Customer::query()->create([
            'customer_number' => 'CUS-TEST-001',
            'name' => 'Service Customer',
            'phone' => '555-0101',
        ]);
    }

    private function serviceJob(Customer $customer): ServiceJob
    {
        return ServiceJob::query()->create([
            'job_number' => 'JOB-TEST-001',
            'customer_id' => $customer->id,
            'device_type' => 'Laptop',
            'reported_problem' => 'Does not start.',
            'requested_service' => 'Diagnose power issue.',
            'service_price' => 200,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
    }

    private function productWithStock(float $quantity): Product
    {
        $product = Product::query()->create([
            'unit_id' => Unit::query()->where('abbreviation', 'pc')->value('id'),
            'sku' => 'PART-TEST-001',
            'name' => 'Power module',
            'purchase_price' => 100,
            'selling_price' => 175,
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
}
