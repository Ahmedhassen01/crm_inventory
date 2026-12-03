<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_admin_can_create_update_and_delete_a_customer(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Customers');

        $this->actingAs($admin)->post(route('customers.store'), [
            'name' => 'New Customer',
            'email' => 'new.customer@example.com',
            'phone' => '+1 555 0102',
            'address' => '12 Market Street',
            'city' => 'Jimma',
            'notes' => 'Prefers email.',
        ])->assertRedirect();

        $customer = Customer::where('email', 'new.customer@example.com')->sole();
        $this->assertSame('Jimma', $customer->city);

        $this->actingAs($admin)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('New Customer')
            ->assertSee('12 Market Street');

        $this->actingAs($admin)->put(route('customers.update', $customer), [
            'name' => 'Updated Customer',
            'email' => 'new.customer@example.com',
            'phone' => '+1 555 0103',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('Updated Customer', $customer->fresh()->name);

        $this->actingAs($admin)->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_a_manager_only_sees_customers_assigned_to_their_branch_or_unassigned(): void
    {
        $main = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $main);
        $mainEmployee = $this->createEmployee('main@example.com', 'Main Employee');
        $mainEmployee->update(['branch_id' => $main->id]);
        $otherEmployee = $this->createEmployee('other@example.com', 'Other Employee');
        $otherEmployee->update(['branch_id' => $other->id]);

        $this->createCustomer('mine@example.com', 'My Branch Customer', 10, $mainEmployee);
        $this->createCustomer('theirs@example.com', 'Other Branch Customer', 10, $otherEmployee);
        $this->createCustomer('free@example.com', 'Unassigned Customer', 10);

        $this->actingAs($manager)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('My Branch Customer')
            ->assertSee('Unassigned Customer')
            ->assertDontSee('Other Branch Customer');
    }

    public function test_an_employee_only_sees_assigned_customers_and_cannot_create_them(): void
    {
        $employee = $this->createEmployee('employee@example.com', 'Employee');
        $this->createCustomer('mine@example.com', 'Assigned Customer', 10, $employee);
        $this->createCustomer('other@example.com', 'Someone Else', 10);

        $this->actingAs($employee)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Assigned Customer')
            ->assertDontSee('Someone Else');

        $this->actingAs($employee)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('customers.store'), [
            'name' => 'Nope',
            'email' => 'nope@example.com',
        ])->assertForbidden();
    }

    public function test_customers_cannot_access_the_staff_customer_directory(): void
    {
        $customer = $this->createCustomerUser();

        $this->actingAs($customer)->get(route('customers.index'))->assertForbidden();
    }

    public function test_a_customer_with_sales_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $employee = $this->createEmployee();
        $product = $this->createProduct();
        $customer = $this->createCustomer();

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 100,
        ]);

        $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        $this->actingAs($admin)->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_portal_customers_cannot_use_the_staff_customer_pages(): void
    {
        $user = $this->createCustomerUser();
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Owner',
            'email' => $user->email,
        ]);

        $this->actingAs($user)->get(route('customers.show', $customer))->assertForbidden();
        $this->actingAs($user)->get(route('customers.index'))->assertForbidden();
    }
}
