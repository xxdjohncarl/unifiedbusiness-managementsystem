<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_administrator_can_view_system_settings(): void
    {
        $administrator = $this->userWithRole('administrator');

        $this->actingAs($administrator)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Company profile')
            ->assertSee('Save company settings');
    }

    public function test_administrator_can_update_company_profile_and_audit_the_change(): void
    {
        $administrator = $this->userWithRole('administrator');
        $profile = [
            'company_name' => 'Rivera Repair and Retail',
            'contact_email' => 'contact@example.test',
            'contact_phone' => '+63 2 555 0100',
            'address' => 'Manila, Philippines',
            'receipt_footer' => 'Thank you for supporting our business.',
        ];

        $this->actingAs($administrator)->put(route('admin.settings.update'), $profile)
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('status', 'Company settings saved.');

        $setting = SystemSetting::query()->where('key', 'profile')->firstOrFail();
        $this->assertSame('company', $setting->group);
        $this->assertSame($profile, $setting->value);
        $this->assertSame($administrator->id, $setting->updated_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $administrator->id,
            'action' => 'admin.settings_updated',
            'subject_type' => SystemSetting::class,
            'subject_id' => $setting->id,
        ]);
    }

    public function test_user_without_settings_permission_cannot_view_settings(): void
    {
        $this->actingAs($this->userWithRole('cashier'))
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    public function test_invalid_contact_email_does_not_create_company_settings(): void
    {
        $administrator = $this->userWithRole('administrator');

        $this->actingAs($administrator)
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), [
                'company_name' => 'Rivera Repair and Retail',
                'contact_email' => 'not-an-email',
                'contact_phone' => '',
                'address' => '',
                'receipt_footer' => '',
            ])
            ->assertSessionHasErrors([
                'contact_email' => 'The contact email field must be a valid email address.',
            ]);

        $this->assertDatabaseCount('system_settings', 0);
    }

    public function test_receipt_escapes_company_name_and_footer_from_settings(): void
    {
        $cashier = $this->userWithRole('cashier');
        $sale = Sale::query()->create([
            'sale_number' => 'RCP-TEST-1',
            'cashier_id' => $cashier->id,
            'status' => 'completed',
            'subtotal' => '100.00',
            'total' => '100.00',
            'tendered_amount' => '100.00',
            'change_amount' => '0.00',
            'payment_status' => 'paid',
            'completed_at' => now(),
        ]);
        $sale->items()->create([
            'item_type' => 'service',
            'description' => 'Repair service',
            'quantity' => '1.000',
            'unit_price' => '100.00',
            'line_total' => '100.00',
        ]);
        Payment::query()->create([
            'sale_id' => $sale->id,
            'method' => 'cash',
            'amount' => '100.00',
            'status' => 'completed',
            'received_by' => $cashier->id,
            'paid_at' => now(),
        ]);
        SystemSetting::query()->create([
            'group' => 'company',
            'key' => 'profile',
            'value' => [
                'company_name' => '<img src=x onerror=alert(1)>',
                'contact_email' => '',
                'contact_phone' => '',
                'address' => '',
                'receipt_footer' => '<script>alert(1)</script>',
            ],
        ]);

        $this->actingAs($cashier)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
