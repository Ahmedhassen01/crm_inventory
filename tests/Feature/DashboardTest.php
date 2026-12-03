<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_guests_see_the_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Log in')
            ->assertSee('Register');
    }

    public function test_admin_dashboard_displays_revenue_kpi_and_inactive_customers(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch('Main Branch', 'Jimma City');
        $product = $this->createProduct('LAP-001', 'Pro Laptop', 1200.00);
        $employee = $this->createEmployee('ahmed@example.com', 'Ahmed Hassen', 20);
        $this->createInventory($branch, $product, 10);

        $inactive = $this->createCustomer('said@example.com', 'Said Ahmed', 120, $employee);
        $this->createCustomer('active@example.com', 'Active Customer', 10);

        $sale = Sale::create([
            'customer_id' => $inactive->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 1200.00,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1200.00,
            'subtotal' => 1200.00,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Admin dashboard');
        $response->assertSee('1,200.00');
        $response->assertSee('Ahmed Hassen');
        $response->assertSee('20 pts');
        $response->assertSee('Said Ahmed');
        $response->assertSee('Inactive customers');
    }

    public function test_admin_dashboard_renders_with_an_empty_database(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin dashboard')
            ->assertSee('No sales yet')
            ->assertSee('Stock levels are healthy')
            ->assertSee('Everyone is engaged')
            ->assertSee('Setup required');
    }

    public function test_manager_dashboard_is_scoped_to_their_branch(): void
    {
        $branch = $this->createBranch('Main Branch', 'Jimma City');
        $manager = $this->createManager('manager@example.com', 'Manager', $branch);
        $product = $this->createProduct('LAP-001', 'Pro Laptop', 1200.00);
        $employee = $this->createEmployee();
        $employee->update(['branch_id' => $branch->id]);
        $this->createInventory($branch, $product, 10);

        $customer = $this->createCustomer('lost@example.com', 'Lost Customer', 120, $employee);

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 1200.00,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1200.00,
            'subtotal' => 1200.00,
        ]);

        $this->actingAs($manager)
            ->get(route('manager.dashboard'))
            ->assertOk()
            ->assertSee('Branch dashboard')
            ->assertSee('Main Branch')
            ->assertSee('1,200.00');
    }

    public function test_staff_dashboard_renders_for_an_employee(): void
    {
        $branch = $this->createBranch();
        $employee = $this->createEmployee();
        $employee->update(['branch_id' => $branch->id]);

        $this->actingAs($employee)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('My workspace')
            ->assertSee('My revenue')
            ->assertSee('KPI score');
    }

    public function test_customer_dashboard_only_shows_the_signed_in_customers_purchases(): void
    {
        $branch = $this->createBranch();
        $seller = $this->createEmployee();
        $user = $this->createCustomerUser();

        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
            'last_purchase_at' => now()->subDays(2),
        ]);

        $other = $this->createCustomer('other@example.com', 'Other Customer', 5);

        $mine = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $seller->id,
            'branch_id' => $branch->id,
            'total_amount' => 250.00,
        ]);

        Sale::create([
            'customer_id' => $other->id,
            'user_id' => $seller->id,
            'branch_id' => $branch->id,
            'total_amount' => 999.00,
        ]);

        $response = $this->actingAs($user)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Purchase history');
        $response->assertSee('$250.00');
        $response->assertDontSee('$999.00');
        $response->assertSee($mine->invoice_number);
    }
}
