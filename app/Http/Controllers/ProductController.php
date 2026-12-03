<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->string('search'));
        $category = trim((string) $request->string('category'));
        $status = (string) $request->string('status');

        $products = Product::query()
            ->withSum('inventories as available_stock', 'stock_quantity')
            ->withCount('inventories')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'lowStockThreshold' => Setting::lowStockThreshold(),
            'categories' => Product::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $this->validated($request);
        $data['sku'] = strtoupper($data['sku']);
        $data['is_active'] = $request->boolean('is_active');

        $product = Product::create($data);

        ActivityLog::record('product.created', 'Product created.', $product, ['sku' => $product->sku]);

        return redirect()
            ->route('products.index')
            ->with('success', "{$product->name} was added to the catalog.");
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', [
            'product' => $product,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $this->validated($request, $product);
        $data['sku'] = strtoupper($data['sku']);
        $data['is_active'] = $request->boolean('is_active');

        $product->update($data);

        ActivityLog::record('product.updated', 'Product updated.', $product, ['sku' => $product->sku]);

        return redirect()
            ->route('products.index')
            ->with('success', "{$product->name} was updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        if ($product->saleItems()->exists()) {
            return redirect()
                ->route('products.index')
                ->with('error', 'This product is referenced by sales and cannot be deleted. Mark it inactive instead.');
        }

        $name = $product->name;
        $product->delete();

        ActivityLog::record('product.deleted', 'Product deleted.', null, ['sku' => $product->sku]);

        return redirect()
            ->route('products.index')
            ->with('success', "{$name} was removed from the catalog.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'sku' => [
                'required',
                'string',
                'max:50',
                'unique:products,sku'.($product ? ','.$product->id : ''),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
