<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return redirect()->route($user->dashboardRoute());
        }

        return view('welcome');
    }

    public function admin(Request $request): View
    {
        return view('admin.dashboard', $this->dashboardData());
    }

    public function manager(Request $request): View
    {
        $branch = $request->user()->branch;

        return view('manager.dashboard', $this->dashboardData($branch));
    }

    public function staff(Request $request): View
    {
        $user = $request->user();
        $branch = $user->branch;

        $salesQuery = Sale::where('user_id', $user->id);

        $products = Product::withSum(
            ['inventories as available_stock' => fn ($query) => $branch
                ? $query->where('branch_id', $branch->id)
                : $query],
            'stock_quantity'
        )->orderBy('name')->get();

        return view('staff.dashboard', [
            'user' => $user,
            'branch' => $branch,
            'salesTotal' => (float) $salesQuery->sum('total_amount'),
            'salesCount' => $salesQuery->count(),
            'recentSales' => Sale::where('user_id', $user->id)
                ->with(['customer', 'branch', 'user', 'items.product'])
                ->latest()
                ->take(5)
                ->get(),
            'assignedCustomers' => Customer::where('assigned_user_id', $user->id)
                ->with('assignedEmployee')
                ->orderBy('last_purchase_at')
                ->take(10)
                ->get(),
            'assignedCount' => Customer::where('assigned_user_id', $user->id)->count(),
            'products' => $products,
            'customers' => Customer::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'employees' => collect([$user]),
            'selectedUserId' => $user->id,
            'inactiveDays' => Setting::inactiveDays(),
        ]);
    }

    public function customer(Request $request): View
    {
        $user = $request->user();
        $customer = $user->customer()->first();

        $sales = $customer
            ? $customer->sales()->with(['items.product', 'branch'])->latest()->paginate(10)
            : null;

        return view('customer.dashboard', [
            'user' => $user,
            'customer' => $customer,
            'sales' => $sales,
            'totalSpent' => $customer ? (float) $customer->sales()->where('status', Sale::STATUS_COMPLETED)->sum('total_amount') : 0.0,
            'purchaseCount' => $customer ? $customer->sales()->count() : 0,
        ]);
    }

    private function dashboardData(?Branch $branch = null): array
    {
        $salesQuery = Sale::query()->when($branch, fn ($query) => $query->where('branch_id', $branch->id));
        $customerQuery = Customer::query()
            ->when($branch, fn ($query) => $query->whereHas(
                'assignedEmployee',
                fn ($query) => $query->where('branch_id', $branch->id)
            ));

        $revenueTrend = $this->revenueTrend($branch);
        $inactiveDays = Setting::inactiveDays();
        $lowStockThreshold = Setting::lowStockThreshold();

        $lowStock = Product::query()
            ->withSum(
                ['inventories as available_stock' => fn ($query) => $branch
                    ? $query->where('branch_id', $branch->id)
                    : $query],
                'stock_quantity'
            )
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product) => ($product->available_stock ?? 0) <= $lowStockThreshold)
            ->take(5)
            ->values();

        $topProducts = SaleItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as sold_quantity'))
            ->when($branch, fn ($query) => $query->whereHas(
                'sale',
                fn ($query) => $query->where('branch_id', $branch->id)
            ))
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('sold_quantity')
            ->take(5)
            ->get();

        $employees = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_EMPLOYEE])
            ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
            ->orderByDesc('kpi_score')
            ->take(5)
            ->get();

        return [
            'branch' => $branch,
            'totalSales' => (float) $salesQuery->sum('total_amount'),
            'salesCount' => $salesQuery->count(),
            'customersCount' => $customerQuery->count(),
            'inactiveCount' => (clone $customerQuery)->inactive($inactiveDays)->count(),
            'inactiveCustomers' => (clone $customerQuery)
                ->inactive($inactiveDays)
                ->with('assignedEmployee')
                ->orderBy('last_purchase_at')
                ->take(8)
                ->get(),
            'employees' => $employees,
            'recentSales' => Sale::query()
                ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
                ->with(['customer', 'branch', 'user', 'items.product'])
                ->latest()
                ->take(6)
                ->get(),
            'lowStock' => $lowStock,
            'topProducts' => $topProducts,
            'revenueTrend' => $revenueTrend,
            'products' => Product::withSum(
                ['inventories as available_stock' => fn ($query) => $branch
                    ? $query->where('branch_id', $branch->id)
                    : $query],
                'stock_quantity'
            )->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'employeesForSale' => User::query()
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_EMPLOYEE])
                ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
                ->orderBy('name')
                ->get(),
            'selectedUserId' => null,
        ];
    }

    private function revenueTrend(?Branch $branch): array
    {
        $start = now()->subDays(6)->startOfDay();

        $sales = Sale::query()
            ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
            ->where('created_at', '>=', $start)
            ->get()
            ->groupBy(fn (Sale $sale) => $sale->created_at->format('Y-m-d'));

        $labels = [];
        $data = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('M j');
            $data[] = (float) ($sales->get($date->format('Y-m-d'))?->sum('total_amount') ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }
}
