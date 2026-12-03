<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class SaleManagementTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_a_sale_records_the_manual_payment_details(): void
    {
        Mail::fake();

        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $employee = $this->createEmployee();
        $employee->update(['branch_id' => $branch->id]);
        $customer = $this->createCustomer('buyer@example.com', 'Buyer', 10);
        $this->createInventory($branch, $product, 10);

        $this->actingAs($employee)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'user_id' => $employee->id,
            'payment_method' => 'card',
            'payment_reference' => 'POS-9988',
            'notes' => 'Paid in full.',
        ])->assertSessionHas('success');

        $sale = Sale::sole();
        $this->assertSame('card', $sale->payment_method);
        $this->assertSame('POS-9988', $sale->payment_reference);
        $this->assertSame(Sale::STATUS_COMPLETED, $sale->status);
        $this->assertSame('Card', $sale->payment_method_label);
    }

    public function test_sales_are_scoped_to_the_signed_in_employee(): void
    {
        $branch = $this->createBranch();
        $product = $this->createProduct();
        $seller = $this->createEmployee('seller@example.com', 'Seller');
        $otherSeller = $this->createEmployee('other@example.com', 'Other Seller');
        $customer = $this->createCustomer('buyer@example.com', 'Buyer');
        $otherCustomer = $this->createCustomer('other@example.com', 'Other Buyer');

        $mine = $this->makeSale($branch, $product, $customer, $seller, 100);
        $theirs = $this->makeSale($branch, $product, $otherCustomer, $otherSeller, 200);

        $this->actingAs($seller)->get(route('sales.index'))
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertDontSee($theirs->invoice_number);

        $this->actingAs($seller)->get(route('sales.show', $mine))->assertOk();
        $this->actingAs($seller)->get(route('sales.show', $theirs))->assertForbidden();
    }

    public function test_a_manager_sees_only_their_branch_sales(): void
    {
        $main = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $main);
        $product = $this->createProduct();
        $seller = $this->createEmployee();
        $customer = $this->createCustomer();

        $mine = $this->makeSale($main, $product, $customer, $seller, 100);
        $theirs = $this->makeSale($other, $product, $customer, $seller, 200);

        $this->actingAs($manager)->get(route('sales.index'))
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertDontSee($theirs->invoice_number);
    }

    public function test_an_admin_can_refund_a_sale_and_stock_is_restored(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $employee = $this->createEmployee();
        $customer = $this->createCustomer();
        $inventory = $this->createInventory($branch, $product, 5);

        $sale = $this->makeSale($branch, $product, $customer, $employee, 2400, 2);

        $this->actingAs($admin)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice_number)
            ->assertSee('Refund this sale');

        $this->actingAs($admin)->post(route('sales.refund', $sale), [
            'refund_reason' => 'Damaged item',
        ])->assertRedirect();

        $sale->refresh();
        $this->assertSame(Sale::STATUS_REFUNDED, $sale->status);
        $this->assertEquals(2400, (float) $sale->refund_amount);
        $this->assertNotNull($sale->refunded_at);
        $this->assertSame(7, $inventory->fresh()->stock_quantity);

        $this->actingAs($admin)->post(route('sales.refund', $sale))
            ->assertSessionHas('error');
    }

    public function test_only_admins_can_refund_sales(): void
    {
        $branch = $this->createBranch();
        $product = $this->createProduct();
        $manager = $this->createManager();
        $employee = $this->createEmployee();
        $customer = $this->createCustomer();
        $sale = $this->makeSale($branch, $product, $customer, $employee, 100);

        $this->actingAs($manager)->post(route('sales.refund', $sale))->assertForbidden();
        $this->actingAs($employee)->post(route('sales.refund', $sale))->assertForbidden();
    }

    private function makeSale($branch, $product, $customer, $employee, float $total, int $quantity = 1): Sale
    {
        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => $total,
            'payment_method' => 'cash',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $total / $quantity,
            'subtotal' => $total,
        ]);

        return $sale;
    }
}
