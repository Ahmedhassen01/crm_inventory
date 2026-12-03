<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $branchId] = $this->range($request);
        $branch = $branchId ? Branch::find($branchId) : null;

        $sales = Sale::query()
            ->where('status', Sale::STATUS_COMPLETED)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));

        $items = SaleItem::query()
            ->whereHas('sale', function ($query) use ($from, $to, $branchId) {
                $query->where('status', Sale::STATUS_COMPLETED)
                    ->whereDate('created_at', '>=', $from)
                    ->whereDate('created_at', '<=', $to)
                    ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));
            });

        $topProducts = (clone $items)
            ->select('product_id', DB::raw('SUM(quantity) as units'), DB::raw('SUM(subtotal) as revenue'))
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('units')
            ->take(8)
            ->get();

        $salesByEmployee = (clone $sales)
            ->select('user_id', DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(total_amount) as revenue'))
            ->with('seller')
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->take(8)
            ->get();

        $salesByBranch = (clone $sales)
            ->select('branch_id', DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(total_amount) as revenue'))
            ->with('branch')
            ->groupBy('branch_id')
            ->orderByDesc('revenue')
            ->get();

        $paymentMix = (clone $sales)
            ->select('payment_method', DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(total_amount) as revenue'))
            ->groupBy('payment_method')
            ->get();

        $daily = (clone $sales)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('SUM(total_amount) as revenue'))
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('revenue', 'day');

        $labels = [];
        $data = [];
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $key = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('M j');
            $data[] = (float) ($daily[$key] ?? 0);
            $cursor->addDay();
        }

        return view('reports.index', [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'branches' => Branch::orderBy('name')->get(),
            'branchId' => $branchId,
            'branch' => $branch,
            'revenue' => (float) (clone $sales)->sum('total_amount'),
            'salesCount' => (clone $sales)->count(),
            'unitsSold' => (int) (clone $items)->sum('quantity'),
            'averageSale' => (float) ((clone $sales)->avg('total_amount') ?? 0),
            'refundedAmount' => (float) Sale::query()
                ->where('status', Sale::STATUS_REFUNDED)
                ->whereDate('refunded_at', '>=', $from)
                ->whereDate('refunded_at', '<=', $to)
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->sum('refund_amount'),
            'topProducts' => $topProducts,
            'salesByEmployee' => $salesByEmployee,
            'salesByBranch' => $salesByBranch,
            'paymentMix' => $paymentMix,
            'chart' => ['labels' => $labels, 'data' => $data],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $branchId] = $this->range($request);

        $sales = Sale::query()
            ->with(['customer', 'seller', 'branch'])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('created_at');

        $filename = 'sales-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($sales) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Invoice',
                'Date',
                'Customer',
                'Seller',
                'Branch',
                'Payment method',
                'Status',
                'Total',
                'Refunded',
            ]);

            $sales->chunk(200, function ($chunk) use ($handle) {
                foreach ($chunk as $sale) {
                    fputcsv($handle, [
                        $sale->invoice_number,
                        $sale->created_at->format('Y-m-d H:i'),
                        $sale->customer?->name,
                        $sale->seller?->name,
                        $sale->branch?->name,
                        $sale->payment_method_label,
                        ucfirst($sale->status),
                        number_format((float) $sale->total_amount, 2, '.', ''),
                        number_format((float) $sale->refund_amount, 2, '.', ''),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?int}
     */
    private function range(Request $request): array
    {
        $user = $request->user();

        $from = $request->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $branchId = $user->isManager()
            ? (int) $user->branch_id
            : ($request->integer('branch') ?: null);

        return [$from, $to, $branchId];
    }
}
