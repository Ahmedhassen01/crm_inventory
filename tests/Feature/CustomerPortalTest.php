<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_a_customer_only_sees_their_own_purchases(): void
    {
        $user = $this->createCustomerUser();
        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $seller = $this->createEmployee();

        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
        ]);
        $other = $this->createCustomer('other@example.com', 'Other Customer', 5);

        $mine = $this->makeSale($branch, $product, $customer, $seller, 250);
        $theirs = $this->makeSale($branch, $product, $other, $seller, 999);

        $this->actingAs($user)->get(route('customer.purchases.index'))
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertDontSee($theirs->invoice_number);

        $this->actingAs($user)->get(route('customer.purchases.show', $mine))
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertSee('Laptop');

        $this->actingAs($user)->get(route('customer.purchases.show', $theirs))->assertForbidden();
    }

    public function test_the_portal_shows_ticket_pages_and_reply_flow(): void
    {
        $user = $this->createCustomerUser();
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
        ]);

        $ticket = SupportTicket::create([
            'customer_id' => $customer->id,
            'created_by' => $user->id,
            'subject' => 'Account question',
            'body' => 'How do I change my phone number?',
            'priority' => 'low',
        ]);

        $this->actingAs($user)->get(route('customer.tickets.index'))->assertOk()->assertSee('Account question');
        $this->actingAs($user)->get(route('customer.tickets.create'))->assertOk();

        $this->actingAs($user)->post(route('customer.tickets.reply', $ticket), [
            'body' => 'Any update?',
        ])->assertRedirect(route('customer.tickets.show', $ticket));

        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'body' => 'Any update?',
        ]);
    }

    private function makeSale($branch, $product, $customer, $seller, float $total): Sale
    {
        if (! $product->inventories()->exists()) {
            $this->createInventory($branch, $product, 100);
        }

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $seller->id,
            'branch_id' => $branch->id,
            'total_amount' => $total,
            'payment_method' => 'cash',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $total,
            'subtotal' => $total,
        ]);

        return $sale;
    }
}
