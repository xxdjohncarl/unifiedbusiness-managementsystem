<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_administrator_can_create_a_user_and_assign_a_role(): void
    {
        $administrator = $this->userWithRole('administrator');
        $cashierRole = Role::query()->where('name', 'cashier')->firstOrFail();

        $this->actingAs($administrator)->post(route('admin.users.store'), [
            'name' => 'Jamie Rivera',
            'email' => 'jamie.rivera@example.test',
            'password' => 'secure-password-123',
            'password_confirmation' => 'secure-password-123',
            'role_ids' => [$cashierRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $createdUser = User::query()->where('email', 'jamie.rivera@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('secure-password-123', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('cashier'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.user_created',
            'subject_id' => $createdUser->id,
        ]);
    }

    public function test_administrator_can_update_another_account_and_disable_it(): void
    {
        $administrator = $this->userWithRole('administrator');
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', 'cashier')->firstOrFail());
        $technicianRole = Role::query()->where('name', 'technician')->firstOrFail();

        $this->actingAs($administrator)->put(route('admin.users.update', $user), [
            'name' => 'Updated Account',
            'email' => 'updated.account@example.test',
            'is_active' => false,
            'role_ids' => [$technicianRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $updatedUser = $user->fresh();
        $this->assertSame('Updated Account', $updatedUser->name);
        $this->assertSame('updated.account@example.test', $updatedUser->email);
        $this->assertFalse($updatedUser->is_active);
        $this->assertTrue($updatedUser->hasRole('technician'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.user_updated',
            'subject_id' => $user->id,
        ]);
    }

    public function test_user_without_user_management_permission_cannot_manage_accounts(): void
    {
        $this->actingAs($this->userWithRole('cashier'))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_account_management_page_escapes_account_names(): void
    {
        $administrator = $this->userWithRole('administrator');
        User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($administrator)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_user_creation_rejects_a_weak_password(): void
    {
        $administrator = $this->userWithRole('administrator');
        $cashierRole = Role::query()->where('name', 'cashier')->firstOrFail();

        $this->actingAs($administrator)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Jamie Rivera',
                'email' => 'jamie.rivera@example.test',
                'password' => 'short',
                'password_confirmation' => 'short',
                'role_ids' => [$cashierRole->id],
            ])
            ->assertSessionHasErrors([
                'password' => 'The password field must be at least 12 characters.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'jamie.rivera@example.test']);
    }

    public function test_user_manager_cannot_disable_the_last_active_administrator(): void
    {
        $administrator = $this->userWithRole('administrator');
        $userManagerRole = Role::query()->create([
            'name' => 'user_manager',
            'label' => 'User Manager',
            'is_system' => false,
        ]);
        $userManagerRole->permissions()->attach(
            Permission::query()->where('name', 'users.manage')->firstOrFail(),
        );
        $userManager = User::factory()->create();
        $userManager->roles()->attach($userManagerRole);
        $cashierRole = Role::query()->where('name', 'cashier')->firstOrFail();

        $this->actingAs($userManager)->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'is_active' => false,
            'role_ids' => [$cashierRole->id],
        ])->assertForbidden();

        $this->assertTrue($administrator->fresh()->is_active);
        $this->assertTrue($administrator->fresh()->hasRole('administrator'));
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'admin.user_updated',
            'subject_id' => $administrator->id,
        ]);
    }

    public function test_administrator_cannot_deactivate_their_own_account(): void
    {
        $administrator = $this->userWithRole('administrator');

        $this->actingAs($administrator)->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'is_active' => false,
            'role_ids' => [$administrator->roles()->firstOrFail()->id],
        ])->assertForbidden();

        $this->assertTrue($administrator->fresh()->is_active);
    }

    public function test_administrator_cannot_remove_their_own_administrator_role(): void
    {
        $administrator = $this->userWithRole('administrator');
        $cashierRole = Role::query()->where('name', 'cashier')->firstOrFail();

        $this->actingAs($administrator)->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'is_active' => true,
            'role_ids' => [$cashierRole->id],
        ])->assertForbidden();

        $this->assertTrue($administrator->fresh()->hasRole('administrator'));
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
