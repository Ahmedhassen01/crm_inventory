<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function show(User $user): View
    {
        abort_unless($user->status === User::STATUS_INVITED, 404);

        return view('auth.accept-invitation', compact('user'));
    }

    public function store(AcceptInvitationRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_INVITED, 404);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ])->save();

        ActivityLog::record('user.invitation_accepted', 'Staff invitation accepted.', $user);

        return redirect()
            ->route('login')
            ->with('success', 'Your password has been set. You can now sign in.');
    }
}
