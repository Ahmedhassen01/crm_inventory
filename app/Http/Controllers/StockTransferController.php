<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockTransfer::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');

        $base = StockTransfer::query()
            ->when($user->isManager(), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->where('from_branch_id', $user->branch_id)
                        ->orWhere('to_branch_id', $user->branch_id);
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('product', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        $transfers = (clone $base)
            ->with(['fromBranch', 'toBranch', 'product', 'creator'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('stock-transfers.index', [
            'transfers' => $transfers,
            'search' => $search,
            'status' => $status,
            'pendingCount' => (clone $base)->where('status', StockTransfer::STATUS_PENDING)->count(),
            'completedCount' => (clone $base)->where('status', StockTransfer::STATUS_COMPLETED)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StockTransfer::class);

        $user = $request->user();

        $fromBranches = Branch::active()
            ->when($user->isManager(), fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();

        $toBranches = Branch::active()
            ->when($user->isManager(), fn ($query) => $query->whereKeyNot($user->branch_id))
            ->orderBy('name')
            ->get();

        return view('stock-transfers.create', [
            'fromBranches' => $fromBranches,
            'toBranches' => $toBranches,
            'products' => Product::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StockTransfer::class);

        $data = $request->validate([
            'from_branch_id' => ['required', 'exists:branches,id'],
            'to_branch_id' => ['required', 'different:from_branch_id', 'exists:branches,id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->guardSourceBranch($request->user(), (int) $data['from_branch_id']);

        $inventory = Inventory::where('branch_id', $data['from_branch_id'])
            ->where('product_id', $data['product_id'])
            ->first();

        if (! $inventory || $inventory->stock_quantity < (int) $data['quantity']) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['quantity' => 'The source branch does not have enough stock for this transfer.']);
        }

        $transfer = StockTransfer::create([
            'from_branch_id' => $data['from_branch_id'],
            'to_branch_id' => $data['to_branch_id'],
            'product_id' => $data['product_id'],
            'quantity' => $data['quantity'],
            'status' => StockTransfer::STATUS_PENDING,
            'created_by' => $request->user()->id,
            'notes' => $data['notes'] ?? null,
        ]);

        ActivityLog::record('stock_transfer.created', 'Stock transfer requested.', $transfer, [
            'from_branch_id' => $transfer->from_branch_id,
            'to_branch_id' => $transfer->to_branch_id,
            'quantity' => $transfer->quantity,
        ]);

        return redirect()
            ->route('stock-transfers.show', $transfer)
            ->with('success', 'Stock transfer created and waiting to be completed.');
    }

    public function show(StockTransfer $stockTransfer): View
    {
        $this->authorize('view', $stockTransfer);

        $stockTransfer->load(['fromBranch', 'toBranch', 'product', 'creator']);

        return view('stock-transfers.show', [
            'transfer' => $stockTransfer,
            'canComplete' => auth()->user()->can('complete', $stockTransfer),
            'canCancel' => auth()->user()->can('cancel', $stockTransfer),
        ]);
    }

    public function complete(StockTransfer $stockTransfer): RedirectResponse
    {
        $this->authorize('complete', $stockTransfer);

        try {
            DB::transaction(function () use ($stockTransfer) {
                $source = Inventory::where('branch_id', $stockTransfer->from_branch_id)
                    ->where('product_id', $stockTransfer->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $source || $source->stock_quantity < $stockTransfer->quantity) {
                    throw new \RuntimeException('The source branch no longer has enough stock for this transfer.');
                }

                $source->decrement('stock_quantity', $stockTransfer->quantity);

                $destination = Inventory::where('branch_id', $stockTransfer->to_branch_id)
                    ->where('product_id', $stockTransfer->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $destination) {
                    $destination = Inventory::create([
                        'branch_id' => $stockTransfer->to_branch_id,
                        'product_id' => $stockTransfer->product_id,
                        'stock_quantity' => 0,
                        'reorder_level' => Setting::defaultReorderLevel(),
                    ]);
                }

                $destination->increment('stock_quantity', $stockTransfer->quantity);

                $stockTransfer->update([
                    'status' => StockTransfer::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            return redirect()
                ->route('stock-transfers.show', $stockTransfer)
                ->with('error', 'Could not complete this transfer: '.$e->getMessage());
        }

        ActivityLog::record('stock_transfer.completed', 'Stock transfer completed.', $stockTransfer);

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', 'Transfer completed. Stock has moved between branches.');
    }

    public function cancel(StockTransfer $stockTransfer): RedirectResponse
    {
        $this->authorize('cancel', $stockTransfer);

        $stockTransfer->update(['status' => StockTransfer::STATUS_CANCELLED]);

        ActivityLog::record('stock_transfer.cancelled', 'Stock transfer cancelled.', $stockTransfer);

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', 'Stock transfer cancelled.');
    }

    private function guardSourceBranch(User $user, int $branchId): void
    {
        if ($user->isManager() && (int) $user->branch_id !== $branchId) {
            abort(403, 'You can only transfer stock out of your own branch.');
        }
    }
}
