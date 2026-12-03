<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile.edit', [
            'customer' => $this->customer($request)->loadMissing('assignedEmployee'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $customer->update($data);

        ActivityLog::record('customer.profile_updated', 'Customer updated their profile.', $customer);

        return redirect()
            ->route('customer.profile.edit')
            ->with('success', 'Your contact details were updated.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user()->customer()->first();

        abort_if(! $customer, 403, 'Your customer profile is not linked yet.');

        return $customer;
    }
}
