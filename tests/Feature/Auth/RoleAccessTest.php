<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_protected_areas(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('manager.dashboard'))->assertRedirect(route('login'));
        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));
        $this->get(route('customer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_an_admin_can_open_every_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('manager.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('staff.dashboard'))->assertOk();
    }

    public function test_a_manager_cannot_open_the_admin_area(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('manager.dashboard'))->assertOk();
    }

    public function test_an_employee_cannot_open_admin_or_manager_areas(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($employee)->get(route('manager.dashboard'))->assertForbidden();
        $this->actingAs($employee)->get(route('staff.dashboard'))->assertOk();
    }

    public function test_a_customer_cannot_open_staff_or_admin_areas(): void
    {
        $customer = $this->createCustomerUser();

        $this->actingAs($customer)->get(route('customer.dashboard'))->assertOk();
        $this->actingAs($customer)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_suspended_users_are_logged_out_on_their_next_request(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee)
            ->get(route('staff.dashboard'))
            ->assertOk();

        $employee->update(['status' => 'suspended']);

        $this->actingAs($employee)
            ->get(route('staff.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_employees_cannot_assign_customers(): void
    {
        $employee = $this->createEmployee();
        $customer = $this->createCustomer();

        $this->actingAs($employee)
            ->post(route('customers.assign', $customer), ['user_id' => $employee->id])
            ->assertForbidden();
    }
}
