<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_admins_and_managers_can_view_reports(): void
    {
        $branch = $this->createBranch('Main Branch');
        $admin = $this->createAdmin();
        $manager = $this->createManager('manager@example.com', 'Manager', $branch);

        $this->actingAs($admin)->get(route('reports.index'))->assertOk()->assertSee('Reports');
        $this->actingAs($manager)->get(route('reports.index'))->assertOk()->assertSee('Main Branch');
    }

    public function test_employees_and_customers_cannot_view_reports(): void
    {
        $this->actingAs($this->createEmployee())->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->createCustomerUser())->get(route('reports.index'))->assertForbidden();
    }

    public function test_reports_show_revenue_for_the_selected_period(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $employee = $this->createEmployee();
        $customer = $this->createCustomer();

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 1200,
            'payment_method' => 'mobile',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1200,
            'subtotal' => 1200,
        ]);

        $this->actingAs($admin)->get(route('reports.index', [
            'from' => now()->subDay()->format('Y-m-d'),
            'to' => now()->addDay()->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('1,200.00')
            ->assertSee('Laptop')
            ->assertSee('Mobile money');
    }

    public function test_reports_can_be_exported_as_csv(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct();
        $employee = $this->createEmployee();
        $customer = $this->createCustomer('buyer@example.com', 'Buyer');

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 500,
            'payment_method' => 'bank',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 500,
            'subtotal' => 500,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.export', [
            'from' => now()->subDay()->format('Y-m-d'),
            'to' => now()->addDay()->format('Y-m-d'),
        ]));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('INV-', $content);
        $this->assertStringContainsString('Buyer', $content);
        $this->assertStringContainsString('500.00', $content);
    }
}
