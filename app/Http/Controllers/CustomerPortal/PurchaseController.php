<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $this->customer($request);

        $sales = $customer->sales()
            ->with(['items.product', 'branch'])
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('customer.purchases.index', [
            'customer' => $customer,
            'sales' => $sales,
            'totalSpent' => (float) $customer->sales()->where('status', Sale::STATUS_COMPLETED)->sum('total_amount'),
            'purchaseCount' => $customer->sales()->count(),
            'refundedCount' => $customer->sales()->where('status', Sale::STATUS_REFUNDED)->count(),
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['items.product', 'branch', 'seller']);

        return view('customer.purchases.show', [
            'customer' => $this->customer($request),
            'sale' => $sale,
        ]);
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user()->customer()->first();

        abort_if(! $customer, 403, 'Your customer profile is not linked yet.');

        return $customer;
    }
}
