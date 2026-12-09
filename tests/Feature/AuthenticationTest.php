<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_sign_in_for_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_active_user_can_sign_in_and_sign_out(): void
    {
        $user = $this->userWithDashboardPermission();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()->assertSee('Sales activity');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_without_dashboard_permission_is_forbidden(): void
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'name' => 'restricted',
            'label' => 'Restricted',
        ]);
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertForbidden();
    }

    public function test_cashier_role_cannot_access_payroll_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $cashier = Role::query()->with('permissions')->where('name', 'cashier')->firstOrFail();
        $permissionNames = $cashier->permissions->pluck('name');

        $this->assertTrue($permissionNames->contains('sales.create'));
        $this->assertFalse($permissionNames->contains('payroll.view'));
        $this->assertFalse($permissionNames->contains('payroll.manage'));
    }

    private function userWithDashboardPermission(): User
    {
        $permission = Permission::query()->create([
            'name' => 'dashboard.view',
            'module' => 'dashboard',
            'label' => 'View dashboard',
        ]);
        $role = Role::query()->create([
            'name' => 'administrator',
            'label' => 'Administrator',
        ]);
        $role->permissions()->attach($permission);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
