<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Mail\StaffInvitationMail;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search'));

        $users = User::query()
            ->with(['roles', 'branch'])
            ->whereIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_ADMIN,
                User::ROLE_MANAGER,
                User::ROLE_EMPLOYEE,
            ])
            ->when($request->user()->isManager(), fn ($query) => $query->where('branch_id', $request->user()->branch_id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Str::password(32),
                'role' => $request->role,
                'status' => User::STATUS_INVITED,
                'branch_id' => $request->branch_id,
            ]);

            $user->assignRole($request->role);

            return $user;
        });

        $this->sendInvitation($user);

        ActivityLog::record('user.invited', 'Staff member invited.', $user, [
            'role' => $user->role,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Staff member created. An invitation email has been sent.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateStaffRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'status' => $request->status,
            'branch_id' => $request->branch_id,
        ]);

        $user->syncRoles([$request->role]);

        ActivityLog::record('user.updated', 'Staff member updated.', $user, [
            'role' => $user->role,
            'status' => $user->status,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Staff member updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        ActivityLog::record('user.deleted', 'Staff member removed.', $user);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Staff member removed successfully.');
    }

    public function resendInvitation(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        abort_unless($user->status === User::STATUS_INVITED, 404);

        $this->sendInvitation($user);

        ActivityLog::record('user.invitation_resent', 'Staff invitation resent.', $user);

        return back()->with('success', 'Invitation email resent.');
    }

    private function sendInvitation(User $user): void
    {
        $url = URL::temporarySignedRoute(
            'invitation.accept',
            now()->addDays(7),
            ['user' => $user->id],
        );

        Mail::to($user->email)->send(new StaffInvitationMail($user, $url));
    }
}
