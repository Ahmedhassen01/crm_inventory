<?php

namespace Tests\Feature\Admin;

use App\Mail\StaffInvitationMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\BuildsErpData;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use BuildsErpData;
    use RefreshDatabase;

    public function test_an_admin_can_invite_a_staff_member(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $branch = $this->createBranch();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Manager',
            'email' => 'new.manager@example.com',
            'phone' => '+1 555 0101',
            'role' => User::ROLE_MANAGER,
            'branch_id' => $branch->id,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $staff = User::where('email', 'new.manager@example.com')->sole();
        $this->assertSame(User::ROLE_MANAGER, $staff->role);
        $this->assertSame(User::STATUS_INVITED, $staff->status);
        $this->assertSame($branch->id, $staff->branch_id);

        Mail::assertSent(StaffInvitationMail::class, fn (StaffInvitationMail $mail) => $mail->hasTo('new.manager@example.com'));
    }

    public function test_an_invited_user_can_accept_the_signed_invitation(): void
    {
        $staff = User::create([
            'name' => 'Invited Person',
            'email' => 'invited@example.com',
            'password' => 'temporary-password',
            'role' => User::ROLE_EMPLOYEE,
            'status' => User::STATUS_INVITED,
        ]);

        $url = URL::temporarySignedRoute('invitation.accept', now()->addDay(), ['user' => $staff->id]);

        $this->get($url)->assertOk()->assertSee('Set your password');

        $this->post($url, [
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $staff->refresh();
        $this->assertSame(User::STATUS_ACTIVE, $staff->status);
        $this->assertTrue(Hash::check('Password123!', $staff->password));
    }

    public function test_an_invitation_requires_a_valid_signature(): void
    {
        $staff = User::create([
            'name' => 'Invited Person',
            'email' => 'invited@example.com',
            'password' => 'temporary-password',
            'role' => User::ROLE_EMPLOYEE,
            'status' => User::STATUS_INVITED,
        ]);

        $this->get(route('invitation.accept', $staff))->assertForbidden();
    }

    public function test_an_admin_can_update_a_staff_members_role_and_status(): void
    {
        $admin = $this->createAdmin();
        $branch = $this->createBranch();
        $staff = $this->createEmployee('staff@example.com', 'Staff Member');

        $this->actingAs($admin)->put(route('admin.users.update', $staff), [
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'phone' => null,
            'role' => User::ROLE_MANAGER,
            'branch_id' => $branch->id,
            'status' => User::STATUS_SUSPENDED,
        ])->assertRedirect(route('admin.users.index'));

        $staff->refresh();
        $this->assertSame(User::ROLE_MANAGER, $staff->role);
        $this->assertSame(User::STATUS_SUSPENDED, $staff->status);
        $this->assertSame($branch->id, $staff->branch_id);
    }

    public function test_non_admin_staff_cannot_manage_users(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.users.store'), [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'role' => User::ROLE_EMPLOYEE,
        ])->assertForbidden();
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->assertNotSoftDeleted($admin);
    }
}
