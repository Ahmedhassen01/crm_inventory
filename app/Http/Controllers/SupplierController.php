<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');

        $suppliers = Supplier::query()
            ->withCount('purchaseOrders')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'status' => $status,
            'activeCount' => Supplier::where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Supplier::class);

        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $supplier = Supplier::create($data);

        ActivityLog::record('supplier.created', 'Supplier created.', $supplier, ['name' => $supplier->name]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', "{$supplier->name} was added to the supplier directory.");
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('suppliers.edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $supplier->update($data);

        ActivityLog::record('supplier.updated', 'Supplier updated.', $supplier, ['name' => $supplier->name]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', "{$supplier->name} was updated.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        if ($supplier->purchaseOrders()->exists()) {
            return redirect()
                ->route('suppliers.index')
                ->with('error', 'This supplier has purchase orders and cannot be deleted. Mark it inactive instead.');
        }

        $name = $supplier->name;
        $supplier->delete();

        ActivityLog::record('supplier.deleted', 'Supplier deleted.', null, ['name' => $name]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', "{$name} was removed.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
