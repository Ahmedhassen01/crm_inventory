<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class CustomerScopeTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_inactive_scope_matches_old_and_never_purchased_customers(): void
    {
        $employee = $this->createEmployee();
        $inactiveAssigned = $this->createCustomer('inactive@example.com', 'Inactive', 120, $employee);
        $neverPurchased = $this->createCustomer('never@example.com', 'Never', null);
        $active = $this->createCustomer('active@example.com', 'Active', 10, $employee);

        $ids = Customer::inactive(90)->pluck('id');

        $this->assertContains($inactiveAssigned->id, $ids);
        $this->assertContains($neverPurchased->id, $ids);
        $this->assertNotContains($active->id, $ids);
    }

    public function test_inactive_scope_can_be_combined_with_other_conditions(): void
    {
        $employee = $this->createEmployee();
        $inactiveAssigned = $this->createCustomer('inactive@example.com', 'Inactive', 120, $employee);
        $neverPurchasedUnassigned = $this->createCustomer('never@example.com', 'Never', null);
        $activeAssigned = $this->createCustomer('active@example.com', 'Active', 10, $employee);

        $ids = Customer::where('assigned_user_id', $employee->id)
            ->inactive(90)
            ->pluck('id');

        $this->assertContains($inactiveAssigned->id, $ids);
        $this->assertNotContains($neverPurchasedUnassigned->id, $ids);
        $this->assertNotContains($activeAssigned->id, $ids);
    }

    public function test_custom_configurable_inactive_window_is_respected(): void
    {
        $customer = $this->createCustomer('customer@example.com', 'Customer', 45);

        $this->assertCount(0, Customer::inactive(90)->get());
        $this->assertCount(1, Customer::inactive(30)->get());
    }
}
