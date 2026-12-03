<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');
        $method = (string) $request->string('payment_method');
        $branchId = $request->integer('branch');
        $from = $request->date('from');
        $to = $request->date('to');

        $base = Sale::query()
            ->when($user->isManager(), fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($user->isEmployee(), fn ($query) => $query->where('user_id', $user->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('customer', function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhere('id', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($method !== '', fn ($query) => $query->where('payment_method', $method))
            ->when($branchId && $user->isAdmin(), fn ($query) => $query->where('branch_id', $branchId))
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to));

        $sales = (clone $base)
            ->with(['customer', 'seller', 'branch'])
            ->withCount('items')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $completed = (clone $base)->where('status', Sale::STATUS_COMPLETED);
        $outstanding = max(
            (float) (clone $completed)->sum('total_amount') - (float) (clone $completed)->sum('amount_paid'),
            0,
        );

        return view('sales.index', [
            'sales' => $sales,
            'search' => $search,
            'status' => $status,
            'method' => $method,
            'branchId' => $branchId,
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
            'branches' => Branch::orderBy('name')->get(),
            'revenue' => (float) (clone $completed)->sum('total_amount'),
            'salesCount' => (clone $base)->count(),
            'refundedCount' => (clone $base)->where('status', Sale::STATUS_REFUNDED)->count(),
            'averageSale' => (float) ((clone $completed)->avg('total_amount') ?? 0),
            'outstanding' => $outstanding,
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['items.product', 'customer', 'seller', 'branch', 'payments.receiver']);

        return view('sales.show', [
            'sale' => $sale,
            'canRefund' => $request->user()->can('refund', $sale),
            'canRecordPayment' => $request->user()->can('recordPayment', $sale),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Sale::class);

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'branch_id' => 'required|exists:branches,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'user_id' => 'required|exists:users,id',
            'payment_method' => 'nullable|in:cash,card,bank,mobile',
            'payment_reference' => 'nullable|string|max:100',
            'amount_paid' => 'nullable|numeric|min:0|max:99999999.99',
            'notes' => 'nullable|string|max:1000',
        ]);

        $actor = $request->user();

        if ($actor->isEmployee()) {
            $data['user_id'] = $actor->id;
        }

        if ($actor->isManager() && (int) $data['branch_id'] !== (int) $actor->branch_id) {
            abort(403, 'You can only record sales for your own branch.');
        }

        try {
            DB::transaction(function () use ($data) {
                $product = Product::findOrFail($data['product_id']);

                // Stock Lock & Check
                $inventory = Inventory::where('branch_id', $data['branch_id'])
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory || $inventory->stock_quantity < $data['quantity']) {
                    throw new \Exception('Stock error: Insufficient stock for this product at selected branch!');
                }

                // 1. Deduct Stock
                $inventory->decrement('stock_quantity', $data['quantity']);

                // 2. Create Sale
                $subtotal = round((float) $product->price * (int) $data['quantity'], 2);
                $amountPaid = array_key_exists('amount_paid', $data) && $data['amount_paid'] !== null
                    ? round((float) $data['amount_paid'], 2)
                    : $subtotal;

                if ($amountPaid > $subtotal) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'The amount paid cannot exceed the sale total of $'.number_format($subtotal, 2).'.',
                    ]);
                }

                $sale = Sale::create([
                    'customer_id' => $data['customer_id'],
                    'user_id' => $data['user_id'],
                    'branch_id' => $data['branch_id'],
                    'total_amount' => $subtotal,
                    'amount_paid' => $amountPaid,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'status' => Sale::STATUS_COMPLETED,
                ]);

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $data['quantity'],
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ]);

                if ($amountPaid > 0) {
                    SalePayment::create([
                        'sale_id' => $sale->id,
                        'amount' => $amountPaid,
                        'method' => $sale->payment_method,
                        'reference' => $sale->payment_reference,
                        'received_by' => $data['user_id'],
                        'paid_at' => now(),
                    ]);
                }

                // 3. CRM & KPI Logic
                $customer = Customer::findOrFail($data['customer_id']);
                $inactiveDays = Setting::inactiveDays();
                $isInactive = $customer->last_purchase_at === null
                    || $customer->last_purchase_at < now()->subDays($inactiveDays);

                if ($isInactive && $customer->assigned_user_id) {
                    User::where('id', $customer->assigned_user_id)->increment('kpi_score', 10);
                }

                // 4. Update customer last purchase
                $customer->update(['last_purchase_at' => now()]);
                Mail::to($customer->email)->send(new InvoiceMail($sale));

                ActivityLog::record('sale.created', 'Sale recorded.', $sale, [
                    'total' => $sale->total_amount,
                    'payment_method' => $sale->payment_method,
                ]);
            });

            return redirect()->back()->with('success', 'Sale recorded successfully and the invoice email was sent.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function recordPayment(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('recordPayment', $sale);

        if ($sale->isRefunded()) {
            return redirect()
                ->back()
                ->with('error', 'Payments cannot be recorded against a refunded sale.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'method' => ['required', 'in:'.implode(',', Sale::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = round((float) $data['amount'], 2);

        if ($amount > $sale->balance_due + 0.001) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['amount' => 'The payment exceeds the outstanding balance of $'.number_format($sale->balance_due, 2).'.']);
        }

        DB::transaction(function () use ($sale, $data, $amount, $request) {
            $sale->payments()->create([
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'received_by' => $request->user()->id,
                'paid_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $sale->increment('amount_paid', $amount);
        });

        ActivityLog::record('sale.payment_recorded', 'Payment recorded against sale.', $sale, [
            'amount' => $amount,
            'method' => $data['method'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Payment of $'.number_format($amount, 2).' recorded against '.$sale->invoice_number.'.');
    }

    public function refund(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('refund', $sale);

        if ($sale->isRefunded()) {
            return redirect()
                ->back()
                ->with('error', 'This sale has already been refunded.');
        }

        $request->validate([
            'refund_reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $sale) {
            $sale->loadMissing('items');

            foreach ($sale->items as $item) {
                $inventory = Inventory::firstOrCreate(
                    [
                        'branch_id' => $sale->branch_id,
                        'product_id' => $item->product_id,
                    ],
                    ['stock_quantity' => 0],
                );

                $inventory->increment('stock_quantity', $item->quantity);
            }

            $sale->update([
                'status' => Sale::STATUS_REFUNDED,
                'refund_amount' => $sale->total_amount,
                'refunded_at' => now(),
                'notes' => trim(($sale->notes ? $sale->notes."\n" : '').'Refund: '.($request->input('refund_reason') ?: 'No reason provided')),
            ]);
        });

        ActivityLog::record('sale.refunded', 'Sale refunded.', $sale, [
            'amount' => $sale->total_amount,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Sale '.$sale->invoice_number.' was refunded and stock restored.');
    }
}
