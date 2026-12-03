<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_admin_can_manage_the_product_catalog(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('products.index'))
            ->assertOk()
            ->assertSee('Products')
            ->assertSee('Add product');

        $this->actingAs($admin)->get(route('products.create'))->assertOk();

        $this->actingAs($admin)->post(route('products.store'), [
            'sku' => 'key-001',
            'name' => 'Mechanical Keyboard',
            'description' => 'Backlit mechanical keyboard.',
            'category' => 'Accessories',
            'price' => 89.50,
            'is_active' => '1',
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'KEY-001')->sole();
        $this->assertSame('Mechanical Keyboard', $product->name);
        $this->assertTrue($product->is_active);

        $this->actingAs($admin)->get(route('products.edit', $product))->assertOk();

        $this->actingAs($admin)->put(route('products.update', $product), [
            'sku' => 'KEY-001',
            'name' => 'Mechanical Keyboard Pro',
            'description' => 'Updated.',
            'category' => 'Accessories',
            'price' => 99.00,
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame('Mechanical Keyboard Pro', $product->name);
        $this->assertFalse($product->is_active);

        $this->actingAs($admin)->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_a_manager_can_manage_products_but_an_employee_cannot(): void
    {
        $manager = $this->createManager();
        $employee = $this->createEmployee();

        $this->actingAs($manager)->get(route('products.index'))->assertOk();
        $this->actingAs($manager)->post(route('products.store'), [
            'sku' => 'MGR-001',
            'name' => 'Manager Product',
            'price' => 10,
        ])->assertRedirect(route('products.index'));

        $this->actingAs($employee)->get(route('products.index'))->assertForbidden();
        $this->actingAs($employee)->post(route('products.store'), [
            'sku' => 'EMP-001',
            'name' => 'Employee Product',
            'price' => 10,
        ])->assertForbidden();
    }

    public function test_product_validation_rejects_duplicate_skus_and_invalid_prices(): void
    {
        $admin = $this->createAdmin();
        $this->createProduct('DUP-001', 'Existing', 10);

        $this->actingAs($admin)->post(route('products.store'), [
            'sku' => 'DUP-001',
            'name' => 'Duplicate',
            'price' => -5,
        ])->assertSessionHasErrors(['sku', 'price']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_a_product_with_sales_history_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $employee = $this->createEmployee();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $customer = $this->createCustomer();

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'total_amount' => 1200,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1200,
            'subtotal' => 1200,
        ]);

        $this->actingAs($admin)->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
