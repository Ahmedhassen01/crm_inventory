<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_a_customer_is_redirected_to_the_customer_dashboard(): void
    {
        $customer = $this->createCustomerUser();

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_an_admin_is_redirected_to_the_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_manager_is_redirected_to_the_branch_dashboard(): void
    {
        $manager = $this->createManager();

        $this->post(route('login'), [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('manager.dashboard'));
    }

    public function test_an_employee_is_redirected_to_the_staff_dashboard(): void
    {
        $employee = $this->createEmployee();

        $this->post(route('login'), [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertRedirect(route('staff.dashboard'));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->createEmployee();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_accounts_cannot_sign_in(): void
    {
        $user = $this->createEmployee();
        $user->update(['status' => 'suspended']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_signed_in_user_can_sign_out(): void
    {
        $user = $this->createEmployee();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
