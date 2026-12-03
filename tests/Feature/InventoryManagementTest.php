<?php

namespace Tests\Feature;

use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_admin_can_view_and_adjust_stock(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);

        $this->actingAs($admin)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Inventory')
            ->assertSee('Laptop')
            ->assertSee('Out of stock');

        $this->actingAs($admin)->post(route('inventory.update'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'stock_quantity' => 25,
            'reorder_level' => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('inventories', [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'stock_quantity' => 25,
            'reorder_level' => 5,
        ]);
    }

    public function test_a_manager_is_restricted_to_their_own_branch(): void
    {
        $branch = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $branch);
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);

        $this->createInventory($branch, $product, 10);
        $this->createInventory($other, $product, 3);

        $this->actingAs($manager)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Main Branch');

        $this->actingAs($manager)->post(route('inventory.update'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'stock_quantity' => 12,
        ])->assertRedirect();

        $this->assertSame(12, Inventory::where('branch_id', $branch->id)->sole()->stock_quantity);

        $this->actingAs($manager)->post(route('inventory.update'), [
            'branch_id' => $other->id,
            'product_id' => $product->id,
            'stock_quantity' => 99,
        ])->assertForbidden();

        $this->assertSame(3, Inventory::where('branch_id', $other->id)->sole()->stock_quantity);
    }

    public function test_employees_cannot_manage_inventory(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($employee)->post(route('inventory.update'), [
            'branch_id' => 1,
            'product_id' => 1,
            'stock_quantity' => 1,
        ])->assertForbidden();
    }

    public function test_low_and_out_of_stock_filters_only_show_matching_products(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();

        $healthy = $this->createProduct('OK-001', 'Healthy Product', 10);
        $low = $this->createProduct('LOW-001', 'Low Product', 10);
        $out = $this->createProduct('OUT-001', 'Out Product', 10);

        $this->createInventory($branch, $healthy, 40);
        $this->createInventory($branch, $low, 3);
        $this->createInventory($branch, $out, 0);

        $this->actingAs($admin)->get(route('inventory.index', ['filter' => 'low']))
            ->assertOk()
            ->assertSee('Low Product')
            ->assertDontSee('Healthy Product');

        $this->actingAs($admin)->get(route('inventory.index', ['filter' => 'out']))
            ->assertOk()
            ->assertSee('Out Product')
            ->assertDontSee('Low Product');
    }
}
