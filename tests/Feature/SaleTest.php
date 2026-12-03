<?php

namespace Tests\Feature;

use App\Mail\InvoiceMail;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    private Branch $branch;

    private Branch $otherBranch;

    private Product $product;

    private User $employee;

    private Customer $inactiveCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = $this->createBranch('Main Branch', 'Jimma City');
        $this->otherBranch = $this->createBranch('Westside Branch', 'Addis Ababa City');
        $this->product = $this->createProduct('LAP-001', 'Pro Laptop', 1200.00);
        $this->employee = $this->createEmployee('seller@example.com', 'Seller');
        $this->inactiveCustomer = $this->createCustomer(
            email: 'lost@example.com',
            name: 'Lost Customer',
            lastPurchaseDays: 120,
            assignedTo: $this->employee,
        );

        $this->createInventory($this->branch, $this->product, 10);
        $this->createInventory($this->otherBranch, $this->product, 4);

        $this->actingAs($this->employee);
    }

    private function salePayload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->inactiveCustomer->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product->id,
            'quantity' => 3,
            'user_id' => $this->employee->id,
        ], $overrides);
    }

    public function test_completing_a_sale_deducts_stock_creates_records_and_sends_invoice(): void
    {
        Mail::fake();

        $response = $this->post(route('sales.store'), $this->salePayload());

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame(7, $this->branchInventory()->stock_quantity);
        $this->assertSame(4, $this->otherBranchInventory()->stock_quantity, 'Other branches must not be affected.');

        $sale = Sale::sole();
        $this->assertEquals(3600.0, (float) $sale->total_amount);
        $this->assertSame($this->inactiveCustomer->id, $sale->customer_id);
        $this->assertSame($this->branch->id, $sale->branch_id);
        $this->assertSame($this->employee->id, $sale->user_id);

        $item = SaleItem::sole();
        $this->assertSame($sale->id, $item->sale_id);
        $this->assertSame($this->product->id, $item->product_id);
        $this->assertSame(3, $item->quantity);
        $this->assertEquals(1200.0, (float) $item->unit_price);
        $this->assertEquals(3600.0, (float) $item->subtotal);

        $this->assertNotNull($this->inactiveCustomer->fresh()->last_purchase_at);

        Mail::assertSent(InvoiceMail::class, function (InvoiceMail $mail) use ($sale): bool {
            return $mail->hasTo('lost@example.com')
                && $mail->sale->is($sale);
        });
    }

    public function test_inactive_assigned_customer_awards_ten_kpi_points(): void
    {
        Mail::fake();

        $this->post(route('sales.store'), $this->salePayload())->assertSessionHas('success');

        $this->assertSame(10, $this->employee->fresh()->kpi_score);
    }

    public function test_active_customer_does_not_award_kpi_points(): void
    {
        Mail::fake();
        $this->inactiveCustomer->update(['last_purchase_at' => now()->subDays(10)]);

        $this->post(route('sales.store'), $this->salePayload())->assertSessionHas('success');

        $this->assertSame(0, $this->employee->fresh()->kpi_score);
    }

    public function test_inactive_customer_without_assignment_does_not_award_kpi_points(): void
    {
        Mail::fake();
        $this->inactiveCustomer->update(['assigned_user_id' => null]);

        $this->post(route('sales.store'), $this->salePayload())->assertSessionHas('success');

        $this->assertSame(0, $this->employee->fresh()->kpi_score);
    }

    public function test_customer_with_no_purchase_history_is_treated_as_inactive(): void
    {
        Mail::fake();
        $this->inactiveCustomer->update(['last_purchase_at' => null]);

        $this->post(route('sales.store'), $this->salePayload())->assertSessionHas('success');

        $this->assertSame(10, $this->employee->fresh()->kpi_score);
        $this->assertNotNull($this->inactiveCustomer->fresh()->last_purchase_at);
    }

    public function test_insufficient_stock_is_rejected_and_nothing_is_persisted(): void
    {
        Mail::fake();
        $originalPurchase = $this->inactiveCustomer->last_purchase_at;

        $response = $this->post(route('sales.store'), $this->salePayload(['quantity' => 11]));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertSame(10, $this->branchInventory()->stock_quantity);
        $this->assertSame(0, $this->employee->fresh()->kpi_score);
        $this->assertSame(
            $originalPurchase->timestamp,
            $this->inactiveCustomer->fresh()->last_purchase_at->timestamp,
        );
        Mail::assertNothingSent();
    }

    public function test_missing_inventory_record_is_rejected(): void
    {
        Mail::fake();
        $unstockedProduct = $this->createProduct('MOU-002', 'Wireless Mouse', 25.50);

        $response = $this->post(route('sales.store'), $this->salePayload([
            'product_id' => $unstockedProduct->id,
        ]));

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('sales', 0);
        Mail::assertNothingSent();
    }

    public function test_sale_is_isolated_to_the_selected_branch(): void
    {
        Mail::fake();

        $this->post(route('sales.store'), $this->salePayload([
            'branch_id' => $this->otherBranch->id,
            'quantity' => 4,
        ]))->assertSessionHas('success');

        $this->assertSame(10, $this->branchInventory()->stock_quantity);
        $this->assertSame(0, $this->otherBranchInventory()->stock_quantity);
    }

    public function test_invalid_payload_is_rejected_by_validation(): void
    {
        Mail::fake();

        $this->post(route('sales.store'), [])
            ->assertSessionHasErrors(['customer_id', 'branch_id', 'product_id', 'quantity', 'user_id']);

        $this->post(route('sales.store'), $this->salePayload(['quantity' => 0]))
            ->assertSessionHasErrors('quantity');

        $this->post(route('sales.store'), $this->salePayload(['product_id' => 999999]))
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('sales', 0);
        Mail::assertNothingSent();
    }

    private function branchInventory(): Inventory
    {
        return Inventory::where('branch_id', $this->branch->id)
            ->where('product_id', $this->product->id)
            ->sole();
    }

    private function otherBranchInventory(): Inventory
    {
        return Inventory::where('branch_id', $this->otherBranch->id)
            ->where('product_id', $this->product->id)
            ->sole();
    }
}
