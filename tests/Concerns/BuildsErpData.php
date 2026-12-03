<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;

trait BuildsErpData
{
    protected function createBranch(string $name = 'Main Branch', string $address = 'City'): Branch
    {
        return Branch::create([
            'name' => $name,
            'address' => $address,
        ]);
    }

    protected function createProduct(string $sku = 'SKU-1', string $name = 'Product', float $price = 100.00): Product
    {
        return Product::create([
            'sku' => $sku,
            'name' => $name,
            'price' => $price,
        ]);
    }

    protected function createEmployee(string $email = 'employee@example.com', string $name = 'Employee', int $kpiScore = 0): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => 'employee',
            'status' => User::STATUS_ACTIVE,
            'kpi_score' => $kpiScore,
        ]);
    }

    protected function createAdmin(string $email = 'admin@example.com', string $name = 'Admin'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    protected function createCustomerUser(string $email = 'customer@example.com', string $name = 'Customer User'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    protected function createManager(string $email = 'manager@example.com', string $name = 'Manager', ?Branch $branch = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
            'branch_id' => $branch?->id,
        ]);
    }

    protected function createInventory(Branch $branch, Product $product, int $stock): Inventory
    {
        return Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'stock_quantity' => $stock,
        ]);
    }

    protected function createCustomer(
        string $email = 'customer@example.com',
        string $name = 'Customer',
        ?int $lastPurchaseDays = 120,
        ?User $assignedTo = null,
    ): Customer {
        return Customer::create([
            'name' => $name,
            'email' => $email,
            'last_purchase_at' => $lastPurchaseDays === null ? null : now()->subDays($lastPurchaseDays),
            'assigned_user_id' => $assignedTo?->id,
        ]);
    }
}
