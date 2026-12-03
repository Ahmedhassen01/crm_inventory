<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_roles_permissions_and_the_demo_dataset(): void
    {
        $this->seed();

        $this->assertDatabaseCount('branches', 2);
        $this->assertDatabaseCount('users', 7);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('inventories', 3);
        $this->assertDatabaseCount('customers', 3);

        $this->assertDatabaseCount('roles', 5);
        $this->assertDatabaseCount('permissions', 15);

        foreach ([
            'superadmin@example.com' => User::ROLE_SUPER_ADMIN,
            'admin@example.com' => User::ROLE_ADMIN,
            'manager@example.com' => User::ROLE_MANAGER,
            'employee@example.com' => User::ROLE_EMPLOYEE,
            'customer@example.com' => User::ROLE_CUSTOMER,
        ] as $email => $role) {
            $user = User::where('email', $email)->sole();
            $this->assertSame($role, $user->role);
            $this->assertTrue($user->isActive());
            $this->assertTrue($user->hasVerifiedEmail());
        }

        $employee = User::where('email', 'ahmed@example.com')->sole();
        $this->assertSame('Ahmed Hassen', $employee->name);
        $this->assertSame('employee', $employee->role);
        $this->assertSame(0, $employee->kpi_score);

        $inactive = Customer::where('email', 'said@example.com')->sole();
        $this->assertTrue($inactive->last_purchase_at->lt(now()->subDays(90)));
        $this->assertSame($employee->id, $inactive->assigned_user_id);

        $active = Customer::where('email', 'abdullahi@example.com')->sole();
        $this->assertTrue($active->last_purchase_at->gt(now()->subDays(90)));
        $this->assertNull($active->assigned_user_id);

        $portal = Customer::where('email', 'customer@example.com')->sole();
        $this->assertNotNull($portal->user_id);

        $adminRole = Role::where('name', User::ROLE_ADMIN)->sole();
        $this->assertTrue($adminRole->permissions()->where('name', 'users.manage')->exists());
        $this->assertTrue(Permission::where('name', 'sales.create')->exists());
    }
}
