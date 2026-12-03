<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseOrder::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');

        $base = PurchaseOrder::query()
            ->when($user->isManager(), fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        $orders = (clone $base)
            ->with(['supplier', 'branch'])
            ->withCount('items')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('purchase-orders.index', [
            'orders' => $orders,
            'search' => $search,
            'status' => $status,
            'totalCount' => (clone $base)->count(),
            'draftCount' => (clone $base)->where('status', PurchaseOrder::STATUS_DRAFT)->count(),
            'orderedCount' => (clone $base)->where('status', PurchaseOrder::STATUS_ORDERED)->count(),
            'outstandingValue' => (float) (clone $base)
                ->whereIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_ORDERED])
                ->sum('total_amount'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PurchaseOrder::class);

        return view('purchase-orders.create', $this->formData($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PurchaseOrder::class);

        $data = $this->validated($request);
        $this->guardBranch($request->user(), (int) $data['branch_id']);

        $order = DB::transaction(function () use ($data, $request) {
            $total = collect($data['items'])->sum(
                fn (array $item) => round((float) $item['unit_cost'] * (int) $item['quantity'], 2)
            );

            $order = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'] ?? null,
                'branch_id' => $data['branch_id'],
                'user_id' => $request->user()->id,
                'reference' => $this->nextReference(),
                'status' => PurchaseOrder::STATUS_DRAFT,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => round((float) $item['unit_cost'] * (int) $item['quantity'], 2),
                ]);
            }

            return $order;
        });

        ActivityLog::record('purchase_order.created', 'Purchase order created.', $order, [
            'reference' => $order->reference,
            'total' => $order->total_amount,
        ]);

        return redirect()
            ->route('purchase-orders.show', $order)
            ->with('success', 'Purchase order '.$order->reference.' was created as a draft.');
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('view', $purchaseOrder);

        $purchaseOrder->load(['supplier', 'branch', 'creator', 'items.product']);

        return view('purchase-orders.show', [
            'order' => $purchaseOrder,
            'canEdit' => auth()->user()->can('update', $purchaseOrder),
            'canOrder' => auth()->user()->can('order', $purchaseOrder),
            'canReceive' => auth()->user()->can('receive', $purchaseOrder),
            'canCancel' => auth()->user()->can('cancel', $purchaseOrder),
        ]);
    }

    public function edit(Request $request, PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('update', $purchaseOrder);

        $purchaseOrder->load('items');

        return view('purchase-orders.edit', array_merge(
            $this->formData($request->user()),
            ['order' => $purchaseOrder],
        ));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('update', $purchaseOrder);

        $data = $this->validated($request);
        $this->guardBranch($request->user(), (int) $data['branch_id']);

        DB::transaction(function () use ($data, $purchaseOrder) {
            $total = collect($data['items'])->sum(
                fn (array $item) => round((float) $item['unit_cost'] * (int) $item['quantity'], 2)
            );

            $purchaseOrder->update([
                'supplier_id' => $data['supplier_id'] ?? null,
                'branch_id' => $data['branch_id'],
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            $purchaseOrder->items()->delete();

            foreach ($data['items'] as $item) {
                $purchaseOrder->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => round((float) $item['unit_cost'] * (int) $item['quantity'], 2),
                ]);
            }
        });

        ActivityLog::record('purchase_order.updated', 'Purchase order updated.', $purchaseOrder);

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order '.$purchaseOrder->reference.' was updated.');
    }

    public function order(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('order', $purchaseOrder);

        $purchaseOrder->update([
            'status' => PurchaseOrder::STATUS_ORDERED,
            'ordered_at' => now(),
        ]);

        ActivityLog::record('purchase_order.ordered', 'Purchase order marked as ordered.', $purchaseOrder);

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order marked as ordered.');
    }

    public function receive(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('receive', $purchaseOrder);

        try {
            DB::transaction(function () use ($purchaseOrder) {
                $purchaseOrder->loadMissing('items');

                foreach ($purchaseOrder->items as $item) {
                    $inventory = Inventory::where('branch_id', $purchaseOrder->branch_id)
                        ->where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $inventory) {
                        $inventory = Inventory::create([
                            'branch_id' => $purchaseOrder->branch_id,
                            'product_id' => $item->product_id,
                            'stock_quantity' => 0,
                            'reorder_level' => Setting::defaultReorderLevel(),
                        ]);
                    }

                    $inventory->increment('stock_quantity', $item->quantity);
                }

                $purchaseOrder->update([
                    'status' => PurchaseOrder::STATUS_RECEIVED,
                    'received_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            return redirect()
                ->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'Could not receive this order: '.$e->getMessage());
        }

        ActivityLog::record('purchase_order.received', 'Purchase order received into stock.', $purchaseOrder, [
            'reference' => $purchaseOrder->reference,
        ]);

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Stock received for '.$purchaseOrder->reference.'. Inventory has been updated.');
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('cancel', $purchaseOrder);

        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_CANCELLED]);

        ActivityLog::record('purchase_order.cancelled', 'Purchase order cancelled.', $purchaseOrder);

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order '.$purchaseOrder->reference.' was cancelled.');
    }

    private function formData(User $user): array
    {
        return [
            'suppliers' => Supplier::active()->orderBy('name')->get(),
            'branches' => Branch::active()
                ->when($user->isManager(), fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get(),
            'products' => Product::active()->orderBy('name')->get(),
            'reorderLevel' => Setting::defaultReorderLevel(),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);
    }

    private function guardBranch(User $user, int $branchId): void
    {
        if ($user->isManager() && (int) $user->branch_id !== $branchId) {
            abort(403, 'You can only manage purchase orders for your own branch.');
        }
    }

    private function nextReference(): string
    {
        $sequence = (int) PurchaseOrder::max('id');

        do {
            $sequence++;
            $reference = 'PO-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        } while (PurchaseOrder::where('reference', $reference)->exists());

        return $reference;
    }
}
