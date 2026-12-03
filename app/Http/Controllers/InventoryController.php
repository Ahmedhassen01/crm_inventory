<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inventory::class);

        $user = $request->user();

        $branches = Branch::query()
            ->when($user->isManager(), fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();

        $branchId = $user->isManager()
            ? (int) $user->branch_id
            : (int) ($request->integer('branch') ?: $branches->first()?->id);

        $branch = $branches->firstWhere('id', $branchId);

        if ($branch) {
            $branchId = $branch->id;
        }

        $search = trim((string) $request->string('search'));
        $filter = (string) $request->string('filter');

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($branch, fn ($query) => $query->with([
                'inventories' => fn ($query) => $query->where('branch_id', $branch->id),
            ]))
            ->when($branch && $filter === 'low', function ($query) use ($branch) {
                $query->where(function ($query) use ($branch) {
                    $query->whereHas('inventories', fn ($query) => $query
                        ->where('branch_id', $branch->id)
                        ->whereColumn('stock_quantity', '<=', 'reorder_level'))
                        ->orWhereDoesntHave('inventories', fn ($query) => $query->where('branch_id', $branch->id));
                });
            })
            ->when($branch && $filter === 'out', function ($query) use ($branch) {
                $query->where(function ($query) use ($branch) {
                    $query->whereHas('inventories', fn ($query) => $query
                        ->where('branch_id', $branch->id)
                        ->where('stock_quantity', 0))
                        ->orWhereDoesntHave('inventories', fn ($query) => $query->where('branch_id', $branch->id));
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stockQuery = Inventory::query()->when($branch, fn ($query) => $query->where('branch_id', $branch->id));

        return view('inventory.index', [
            'branches' => $branches,
            'branch' => $branch,
            'branchId' => $branchId,
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'totalUnits' => (int) (clone $stockQuery)->sum('stock_quantity'),
            'lowStockCount' => (clone $stockQuery)->whereColumn('stock_quantity', '<=', 'reorder_level')->count(),
            'outOfStockCount' => (clone $stockQuery)->where('stock_quantity', 0)->count(),
            'defaultReorderLevel' => Setting::defaultReorderLevel(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Inventory::class);

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'product_id' => ['required', 'exists:products,id'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reorder_level' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $branchId = (int) $data['branch_id'];

        $this->authorize('create', [Inventory::class, $branchId]);

        $inventory = Inventory::firstOrNew([
            'branch_id' => $branchId,
            'product_id' => $data['product_id'],
        ]);

        $previous = $inventory->exists ? $inventory->stock_quantity : 0;

        $inventory->fill([
            'stock_quantity' => $data['stock_quantity'],
            'reorder_level' => $data['reorder_level'] ?? Setting::defaultReorderLevel(),
        ])->save();

        ActivityLog::record('inventory.updated', 'Stock level adjusted.', $inventory, [
            'from' => $previous,
            'to' => $inventory->stock_quantity,
            'branch_id' => $branchId,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Stock level updated for '.$inventory->product->name.'.');
    }
}
