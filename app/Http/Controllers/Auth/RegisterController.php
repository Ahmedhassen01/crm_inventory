<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password,
                'role' => User::ROLE_CUSTOMER,
                'status' => User::STATUS_ACTIVE,
            ]);

            $user->assignRole(User::ROLE_CUSTOMER);

            $customer = Customer::where('email', $request->email)->first();

            if ($customer && $customer->user_id) {
                throw ValidationException::withMessages([
                    'email' => 'This email is already linked to another account.',
                ]);
            }

            if ($customer) {
                // Existing CRM record: attach the new portal login without
                // losing purchase history or assignment data.
                $customer->update([
                    'user_id' => $user->id,
                    'phone' => $customer->phone ?: $request->phone,
                ]);
            } else {
                Customer::create([
                    'user_id' => $user->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'last_purchase_at' => null,
                ]);
            }

            return $user;
        });

        ActivityLog::record('auth.register', 'Customer account registered.', $user);

        Auth::login($user);

        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Your account has been created. Please verify your email address.');
    }
}
