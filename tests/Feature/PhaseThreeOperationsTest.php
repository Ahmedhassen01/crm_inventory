<?php

namespace Tests\Feature;

use App\Mail\TicketCreatedMail;
use App\Mail\TicketReplyMail;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Setting;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class PhaseThreeOperationsTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_admin_can_manage_branches_but_a_manager_cannot(): void
    {
        $admin = $this->createAdmin();
        $manager = $this->createManager();

        $this->actingAs($manager)->get(route('branches.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('branches.store'), [
            'name' => 'Manager Branch',
            'address' => 'Somewhere',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('branches.store'), [
            'name' => 'North Branch',
            'code' => 'NORTH',
            'address' => 'North Street',
            'phone' => '+1 555 0400',
            'email' => 'north@example.com',
            'is_active' => '1',
        ])->assertRedirect(route('branches.index'));

        $branch = Branch::where('code', 'NORTH')->sole();
        $this->assertTrue($branch->is_active);

        $this->actingAs($admin)->put(route('branches.update', $branch), [
            'name' => 'North Branch HQ',
            'code' => 'NORTH',
            'address' => 'North Street',
            'is_active' => '0',
        ])->assertRedirect(route('branches.index'));

        $this->assertFalse($branch->fresh()->is_active);
        $this->assertSame('North Branch HQ', $branch->fresh()->name);

        $this->actingAs($admin)->delete(route('branches.destroy', $branch))
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }

    public function test_a_branch_with_staff_or_stock_history_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct();
        $this->createInventory($branch, $product, 4);

        $this->actingAs($admin)->delete(route('branches.destroy', $branch))
            ->assertRedirect(route('branches.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
    }

    public function test_admins_can_update_operational_settings(): void
    {
        $admin = $this->createAdmin();
        $manager = $this->createManager();

        $this->actingAs($manager)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($manager)->put(route('settings.update'), [])->assertForbidden();

        $this->actingAs($admin)->put(route('settings.update'), [
            'company_name' => 'Acme Retail',
            'support_email' => 'help@acme.test',
            'inactive_days' => 30,
            'low_stock_threshold' => 7,
            'default_reorder_level' => 9,
            'invoice_footer' => 'Acme Retail — thank you.',
            'ticket_notifications' => '1',
        ])->assertRedirect(route('settings.edit'));

        $this->assertSame('Acme Retail', Setting::companyName());
        $this->assertSame('help@acme.test', Setting::supportEmail());
        $this->assertSame(30, Setting::inactiveDays());
        $this->assertSame(7, Setting::lowStockThreshold());
        $this->assertSame(9, Setting::defaultReorderLevel());
        $this->assertTrue(Setting::ticketNotificationsEnabled());

        $this->actingAs($admin)->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Acme Retail');
    }

    public function test_managers_can_manage_suppliers_but_employees_cannot(): void
    {
        $manager = $this->createManager();
        $employee = $this->createEmployee();

        $this->actingAs($employee)->get(route('suppliers.index'))->assertForbidden();

        $this->actingAs($manager)->post(route('suppliers.store'), [
            'name' => 'Acme Wholesale',
            'contact_name' => 'Jane Buyer',
            'email' => 'jane@acme.test',
            'phone' => '+1 555 0500',
            'address' => 'Warehouse Road',
            'notes' => 'Net 30 terms',
            'is_active' => '1',
        ])->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::where('name', 'Acme Wholesale')->sole();
        $this->assertTrue($supplier->is_active);

        $this->actingAs($manager)->put(route('suppliers.update', $supplier), [
            'name' => 'Acme Wholesale Ltd',
            'is_active' => '1',
        ])->assertRedirect(route('suppliers.index'));

        $this->assertSame('Acme Wholesale Ltd', $supplier->fresh()->name);
    }

    public function test_a_purchase_order_can_be_ordered_and_received_into_stock(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $product = $this->createProduct('LAP-001', 'Laptop', 1200);
        $supplier = Supplier::create(['name' => 'Tech Supplier', 'is_active' => true]);

        $this->actingAs($admin)->post(route('purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'branch_id' => $branch->id,
            'notes' => 'Replenishment',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => 900],
            ],
        ])->assertRedirect();

        $order = PurchaseOrder::sole();
        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $order->status);
        $this->assertEquals(2700, (float) $order->total_amount);
        $this->assertCount(1, $order->items);

        $this->actingAs($admin)->post(route('purchase-orders.order', $order))
            ->assertRedirect(route('purchase-orders.show', $order));
        $this->assertSame(PurchaseOrder::STATUS_ORDERED, $order->fresh()->status);

        $this->actingAs($admin)->post(route('purchase-orders.receive', $order))
            ->assertRedirect(route('purchase-orders.show', $order));

        $this->assertSame(PurchaseOrder::STATUS_RECEIVED, $order->fresh()->status);
        $this->assertSame(3, Inventory::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('stock_quantity'));

        $this->actingAs($admin)->post(route('purchase-orders.receive', $order))
            ->assertForbidden();
    }

    public function test_managers_only_see_and_create_purchase_orders_for_their_branch(): void
    {
        $main = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $main);
        $product = $this->createProduct();
        $supplier = Supplier::create(['name' => 'Tech Supplier', 'is_active' => true]);

        $this->actingAs($manager)->post(route('purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'branch_id' => $other->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 10],
            ],
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'branch_id' => $main->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 10],
            ],
        ])->assertRedirect();

        $mine = PurchaseOrder::sole();
        $this->assertSame($main->id, $mine->branch_id);

        $foreign = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'branch_id' => $other->id,
            'user_id' => $manager->id,
            'reference' => 'PO-FOREIGN',
            'status' => PurchaseOrder::STATUS_DRAFT,
            'total_amount' => 10,
        ]);

        $this->actingAs($manager)->get(route('purchase-orders.index'))
            ->assertOk()
            ->assertSee($mine->reference)
            ->assertDontSee($foreign->reference);

        $this->actingAs($manager)->get(route('purchase-orders.show', $foreign))->assertForbidden();
    }

    public function test_a_stock_transfer_moves_stock_between_branches(): void
    {
        $admin = $this->createAdmin();
        $from = $this->createBranch('Main Branch');
        $to = $this->createBranch('Westside Branch');
        $product = $this->createProduct();
        $source = $this->createInventory($from, $product, 10);

        $this->actingAs($admin)->post(route('stock-transfers.store'), [
            'from_branch_id' => $from->id,
            'to_branch_id' => $to->id,
            'product_id' => $product->id,
            'quantity' => 4,
            'notes' => 'Rebalance stock',
        ])->assertRedirect();

        $transfer = StockTransfer::sole();
        $this->assertSame(StockTransfer::STATUS_PENDING, $transfer->status);
        $this->assertSame(10, $source->fresh()->stock_quantity);

        $this->actingAs($admin)->post(route('stock-transfers.complete', $transfer))
            ->assertRedirect(route('stock-transfers.show', $transfer));

        $this->assertSame(StockTransfer::STATUS_COMPLETED, $transfer->fresh()->status);
        $this->assertSame(6, $source->fresh()->stock_quantity);
        $this->assertSame(4, Inventory::where('branch_id', $to->id)
            ->where('product_id', $product->id)
            ->value('stock_quantity'));
    }

    public function test_a_transfer_cannot_exceed_available_source_stock(): void
    {
        $admin = $this->createAdmin();
        $from = $this->createBranch('Main Branch');
        $to = $this->createBranch('Westside Branch');
        $product = $this->createProduct();
        $this->createInventory($from, $product, 2);

        $this->actingAs($admin)->post(route('stock-transfers.store'), [
            'from_branch_id' => $from->id,
            'to_branch_id' => $to->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('stock_transfers', 0);
    }

    public function test_managers_can_only_transfer_stock_out_of_their_own_branch(): void
    {
        $main = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $main);
        $product = $this->createProduct();
        $this->createInventory($other, $product, 10);

        $this->actingAs($manager)->post(route('stock-transfers.store'), [
            'from_branch_id' => $other->id,
            'to_branch_id' => $main->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertForbidden();
    }

    public function test_partial_payments_are_tracked_and_can_be_completed_later(): void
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
            'quantity' => 1,
            'user_id' => $employee->id,
            'payment_method' => 'cash',
            'amount_paid' => 500,
        ])->assertSessionHas('success');

        $sale = Sale::sole();
        $this->assertEquals(1200, (float) $sale->total_amount);
        $this->assertEquals(500, (float) $sale->amount_paid);
        $this->assertEquals(700, $sale->balance_due);
        $this->assertSame(Sale::PAYMENT_PARTIAL, $sale->payment_status);
        $this->assertSame('Partially paid', $sale->payment_status_label);

        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $sale->id,
            'amount' => 500,
            'method' => 'cash',
        ]);

        $this->actingAs($employee)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Payment history')
            ->assertSee('Record a payment');

        $this->actingAs($employee)->post(route('sales.payments.store', $sale), [
            'amount' => 700,
            'method' => 'card',
            'reference' => 'CARD-1',
        ])->assertSessionHas('success');

        $sale->refresh();
        $this->assertEquals(1200, (float) $sale->amount_paid);
        $this->assertSame(0.0, $sale->balance_due);
        $this->assertSame(Sale::PAYMENT_PAID, $sale->payment_status);
        $this->assertDatabaseCount('sale_payments', 2);

        $this->actingAs($employee)->post(route('sales.payments.store', $sale), [
            'amount' => 10,
            'method' => 'cash',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(2, SalePayment::count());
    }

    public function test_the_sale_ledger_defaults_to_paid_when_no_amount_is_supplied(): void
    {
        $branch = $this->createBranch();
        $product = $this->createProduct();
        $seller = $this->createEmployee();
        $customer = $this->createCustomer();

        $sale = Sale::create([
            'customer_id' => $customer->id,
            'user_id' => $seller->id,
            'branch_id' => $branch->id,
            'total_amount' => 250,
            'payment_method' => 'cash',
        ]);

        $this->assertEquals(250, (float) $sale->fresh()->amount_paid);
        $this->assertSame(0.0, $sale->balance_due);
        $this->assertSame(Sale::PAYMENT_PAID, $sale->payment_status);
    }

    public function test_a_customer_can_update_their_profile(): void
    {
        $user = $this->createCustomerUser();
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
            'phone' => '000',
        ]);

        $this->actingAs($user)->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Portal Customer');

        $this->actingAs($user)->put(route('customer.profile.update'), [
            'name' => 'Updated Customer',
            'phone' => '+1 555 0600',
            'address' => '1 New Street',
            'city' => 'Jimma',
        ])->assertRedirect(route('customer.profile.edit'));

        $customer->refresh();
        $this->assertSame('Updated Customer', $customer->name);
        $this->assertSame('+1 555 0600', $customer->phone);
        $this->assertSame('1 New Street', $customer->address);
        $this->assertSame('Jimma', $customer->city);
    }

    public function test_ticket_notifications_email_support_and_the_customer(): void
    {
        Mail::fake();

        Setting::set(Setting::SUPPORT_EMAIL, 'support@example.com');
        Setting::set(Setting::TICKET_NOTIFICATIONS, true);

        $user = $this->createCustomerUser();
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
        ]);

        $this->actingAs($user)->post(route('customer.tickets.store'), [
            'subject' => 'Delivery question',
            'body' => 'Where is my order?',
            'priority' => 'normal',
        ])->assertRedirect();

        $ticket = SupportTicket::sole();

        Mail::assertSent(TicketCreatedMail::class, fn (TicketCreatedMail $mail) => $mail->hasTo('support@example.com'));

        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('tickets.reply', $ticket), [
            'body' => 'It ships tomorrow.',
        ])->assertRedirect(route('tickets.show', $ticket));

        Mail::assertSent(TicketReplyMail::class, fn (TicketReplyMail $mail) => $mail->hasTo($customer->email));

        $this->actingAs($admin)->post(route('tickets.reply', $ticket), [
            'body' => 'Internal note only.',
            'is_internal' => '1',
        ])->assertRedirect(route('tickets.show', $ticket));

        Mail::assertSent(TicketReplyMail::class, 1);
    }

    public function test_ticket_notifications_can_be_disabled_in_settings(): void
    {
        Mail::fake();

        Setting::set(Setting::SUPPORT_EMAIL, 'support@example.com');
        Setting::set(Setting::TICKET_NOTIFICATIONS, false);

        $user = $this->createCustomerUser();
        Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
        ]);

        $this->actingAs($user)->post(route('customer.tickets.store'), [
            'subject' => 'No email please',
            'body' => 'Testing notification toggle.',
            'priority' => 'low',
        ])->assertRedirect();

        Mail::assertNothingSent();
    }
}
