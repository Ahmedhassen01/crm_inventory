<?php

namespace Tests\Feature\Auth;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_the_registration_page(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your customer account');
    }

    public function test_a_customer_can_register_and_gets_a_linked_profile(): void
    {
        Notification::fake();

        $response = $this->post(route('register'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+1 555 0100',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'jane@example.com')->sole();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertTrue($user->isActive());
        $this->assertAuthenticatedAs($user);

        $customer = Customer::where('user_id', $user->id)->sole();
        $this->assertSame('Jane Doe', $customer->name);
        $this->assertSame('jane@example.com', $customer->email);
    }

    public function test_public_registration_always_creates_a_customer_even_if_a_role_is_submitted(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertSame(
            User::ROLE_CUSTOMER,
            User::where('email', 'sneaky@example.com')->sole()->role,
        );
    }

    public function test_registration_links_an_existing_unlinked_customer_record(): void
    {
        Notification::fake();

        $legacy = Customer::create([
            'name' => 'Legacy Buyer',
            'email' => 'legacy@example.com',
            'phone' => '+1 555 0199',
            'last_purchase_at' => now()->subDays(30),
        ]);

        $this->post(route('register'), [
            'name' => 'Legacy Buyer',
            'email' => 'legacy@example.com',
            'phone' => '+1 555 0100',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'legacy@example.com')->sole();
        $legacy->refresh();

        $this->assertSame($user->id, $legacy->user_id);
        $this->assertSame('+1 555 0199', $legacy->phone, 'Existing CRM phone should be preserved.');
        $this->assertSame(1, Customer::where('email', 'legacy@example.com')->count());
    }

    public function test_registration_requires_terms_a_unique_email_and_confirmed_password(): void
    {
        $this->post(route('register'), [
            'name' => 'No Terms',
            'email' => 'noterms@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('terms');

        User::create([
            'name' => 'Existing',
            'email' => 'existing@example.com',
            'password' => 'password',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->post(route('register'), [
            'name' => 'Duplicate',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertSessionHasErrors('email');

        $this->post(route('register'), [
            'name' => 'Mismatch',
            'email' => 'mismatch@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Different123!',
            'terms' => '1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'noterms@example.com']);
    }
}
