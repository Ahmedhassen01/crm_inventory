<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_product_catalog_returns_prices_and_aggregate_stock_across_branches(): void
    {
        $main = $this->createBranch('Main Branch', 'Jimma City');
        $west = $this->createBranch('Westside Branch', 'Addis Ababa City');

        $laptop = $this->createProduct('LAP-001', 'Pro Laptop', 1200.00);
        $mouse = $this->createProduct('MOU-002', 'Wireless Mouse', 25.50);

        $this->createInventory($main, $laptop, 10);
        $this->createInventory($west, $laptop, 5);
        $this->createInventory($main, $mouse, 50);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure([
                'status',
                'data' => [
                    ['sku', 'product_name', 'price', 'available_stock'],
                ],
            ]);

        $data = collect($response->json('data'))->keyBy('sku');

        $this->assertCount(2, $data);
        $this->assertSame('Pro Laptop', $data['LAP-001']['product_name']);
        $this->assertEquals(1200, $data['LAP-001']['price']);
        $this->assertSame(15, $data['LAP-001']['available_stock']);
        $this->assertSame('Wireless Mouse', $data['MOU-002']['product_name']);
        $this->assertEquals(25.5, $data['MOU-002']['price']);
        $this->assertSame(50, $data['MOU-002']['available_stock']);
    }

    public function test_product_without_inventory_reports_zero_stock(): void
    {
        $this->createProduct('EMPTY-001', 'Unstocked Product', 9.99);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();
        $this->assertSame(0, $response->json('data.0.available_stock'));
    }

    public function test_empty_catalog_returns_a_successful_empty_list(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'data' => [],
            ]);
    }
}
