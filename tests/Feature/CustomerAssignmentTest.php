<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class CustomerAssignmentTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_employee_can_be_assigned_to_a_customer(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $customer = $this->createCustomer('customer@example.com', 'Customer', 120);
        $employee = $this->createEmployee('employee@example.com', 'Employee');

        $response = $this->post(route('customers.assign', $customer), [
            'user_id' => $employee->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame($employee->id, $customer->fresh()->assigned_user_id);
    }

    public function test_assignment_requires_an_existing_user(): void
    {
        $this->actingAs($this->createAdmin());

        $customer = $this->createCustomer('customer@example.com', 'Customer', 120);

        $response = $this->post(route('customers.assign', $customer), [
            'user_id' => 999999,
        ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertNull($customer->fresh()->assigned_user_id);
    }

    public function test_assignment_requires_a_user_id(): void
    {
        $this->actingAs($this->createAdmin());

        $customer = $this->createCustomer('customer@example.com', 'Customer', 120);

        $this->post(route('customers.assign', $customer), [])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'assigned_user_id' => null,
        ]);
    }
}
