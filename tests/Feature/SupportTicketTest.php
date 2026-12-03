<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_a_customer_can_open_and_view_a_ticket(): void
    {
        $user = $this->createCustomerUser();
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Portal Customer',
            'email' => $user->email,
        ]);

        $this->actingAs($user)->get(route('customer.tickets.create'))->assertOk();

        $this->actingAs($user)->post(route('customer.tickets.store'), [
            'subject' => 'Where is my order?',
            'body' => 'My invoice says delivered but I have not received it.',
            'priority' => 'high',
        ])->assertRedirect();

        $ticket = SupportTicket::sole();
        $this->assertSame($customer->id, $ticket->customer_id);
        $this->assertSame(SupportTicket::STATUS_OPEN, $ticket->status);
        $this->assertSame(SupportTicket::PRIORITY_HIGH, $ticket->priority);

        $this->actingAs($user)->get(route('customer.tickets.index'))
            ->assertOk()
            ->assertSee('Where is my order?');

        $this->actingAs($user)->get(route('customer.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Where is my order?');
    }

    public function test_customers_cannot_view_or_reply_to_another_customers_ticket(): void
    {
        $owner = $this->createCustomerUser('owner@example.com');
        $ownerCustomer = Customer::create([
            'user_id' => $owner->id,
            'name' => 'Owner',
            'email' => $owner->email,
        ]);
        $ticket = SupportTicket::create([
            'customer_id' => $ownerCustomer->id,
            'created_by' => $owner->id,
            'subject' => 'Private issue',
            'body' => 'Secret',
            'priority' => 'normal',
        ]);

        $intruder = $this->createCustomerUser('intruder@example.com');
        Customer::create([
            'user_id' => $intruder->id,
            'name' => 'Intruder',
            'email' => $intruder->email,
        ]);

        $this->actingAs($intruder)->get(route('customer.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($intruder)->post(route('customer.tickets.reply', $ticket), [
            'body' => 'Hijack',
        ])->assertForbidden();
    }

    public function test_staff_can_triage_and_reply_to_tickets(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('buyer@example.com', 'Buyer');
        $ticket = SupportTicket::create([
            'customer_id' => $customer->id,
            'subject' => 'Refund request',
            'body' => 'I need a refund.',
            'priority' => 'normal',
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->actingAs($admin)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Refund request');

        $this->actingAs($admin)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('I need a refund.');

        $this->actingAs($admin)->post(route('tickets.reply', $ticket), [
            'body' => 'We are looking into this.',
            'is_internal' => '1',
        ])->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'body' => 'We are looking into this.',
            'is_internal' => true,
        ]);

        $this->actingAs($admin)->put(route('tickets.update', $ticket), [
            'status' => SupportTicket::STATUS_RESOLVED,
            'priority' => SupportTicket::PRIORITY_HIGH,
            'assigned_to' => $admin->id,
        ])->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(SupportTicket::STATUS_RESOLVED, $ticket->status);
        $this->assertSame(SupportTicket::PRIORITY_HIGH, $ticket->priority);
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_managers_only_see_tickets_for_their_branch_customers(): void
    {
        $main = $this->createBranch('Main Branch');
        $other = $this->createBranch('Westside Branch');
        $manager = $this->createManager('manager@example.com', 'Manager', $main);
        $mainEmployee = $this->createEmployee('main@example.com', 'Main Employee');
        $mainEmployee->update(['branch_id' => $main->id]);
        $otherEmployee = $this->createEmployee('other@example.com', 'Other Employee');
        $otherEmployee->update(['branch_id' => $other->id]);

        $mine = $this->createCustomer('mine@example.com', 'Mine', 10, $mainEmployee);
        $theirs = $this->createCustomer('theirs@example.com', 'Theirs', 10, $otherEmployee);

        SupportTicket::create([
            'customer_id' => $mine->id,
            'subject' => 'Main branch ticket',
            'body' => 'Help',
            'priority' => 'normal',
        ]);

        SupportTicket::create([
            'customer_id' => $theirs->id,
            'subject' => 'Other branch ticket',
            'body' => 'Help',
            'priority' => 'normal',
        ]);

        $this->actingAs($manager)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Main branch ticket')
            ->assertDontSee('Other branch ticket');
    }

    public function test_a_customer_reply_reopens_a_closed_ticket(): void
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
            'subject' => 'Closed issue',
            'body' => 'Original',
            'priority' => 'normal',
            'status' => SupportTicket::STATUS_CLOSED,
            'resolved_at' => now()->subDay(),
        ]);

        $this->actingAs($user)->post(route('customer.tickets.reply', $ticket), [
            'body' => 'It is still broken.',
        ])->assertRedirect(route('customer.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(SupportTicket::STATUS_OPEN, $ticket->status);
        $this->assertNull($ticket->resolved_at);
    }
}
