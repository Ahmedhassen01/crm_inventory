<x-layouts.app title="Reports">
    <x-slot:header>
        <x-ui.page-header
            title="Reports"
            description="{{ $branch ? $branch->name : 'Company-wide' }} performance from {{ \Illuminate\Support\Carbon::parse($from)->format('M j, Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('M j, Y') }}."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('reports.export', request()->query()) }}" variant="secondary">
                    <x-icon name="download" class="h-4 w-4" />
                    Export CSV
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="from" class="mb-1.5 block text-sm font-medium text-slate-700">From</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label for="to" class="mb-1.5 block text-sm font-medium text-slate-700">To</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            @if (auth()->user()->isAdmin())
                <div>
                    <label for="branch" class="mb-1.5 block text-sm font-medium text-slate-700">Branch</label>
                    <select id="branch" name="branch" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">All branches</option>
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected((int) $branchId === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="flex items-end gap-2 lg:col-span-2">
                <x-ui.button type="submit" variant="secondary">Apply</x-ui.button>
                <x-ui.button href="{{ route('reports.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat-card label="Revenue" value="${{ number_format($revenue, 2) }}" hint="Completed sales" icon="money" tone="brand" />
        <x-ui.stat-card label="Transactions" value="{{ number_format($salesCount) }}" hint="Completed sales" icon="cart" tone="emerald" />
        <x-ui.stat-card label="Units sold" value="{{ number_format($unitsSold) }}" hint="Across all products" icon="box" tone="sky" />
        <x-ui.stat-card label="Average sale" value="${{ number_format($averageSale, 2) }}" hint="Per transaction" icon="trending" tone="amber" />
        <x-ui.stat-card label="Refunded" value="${{ number_format($refundedAmount, 2) }}" hint="Within selected range" icon="warning" tone="rose" />
    </div>

    <x-ui.card title="Revenue trend" description="Daily completed sales">
        <div
            data-chart="area"
            data-height="320"
            data-labels="{{ Js::from($chart['labels']) }}"
            data-series="{{ Js::from([['name' => 'Revenue', 'data' => $chart['data']]]) }}"
        ></div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-ui.card title="Top products" description="Ranked by units sold">
            @if ($topProducts->isEmpty())
                <x-ui.empty-state icon="box" title="No product sales" description="Completed sales will populate this ranking." />
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Product</th>
                                <th class="px-5 py-3 text-right">Units</th>
                                <th class="px-5 py-3 text-right sm:px-6">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($topProducts as $item)
                                <tr class="table-row">
                                    <td class="px-5 py-3 sm:px-6">
                                        <p class="font-semibold text-slate-900">{{ $item->product?->name ?? 'Deleted product' }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->product?->sku }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-right text-slate-700">{{ number_format((int) $item->units) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">${{ number_format((float) $item->revenue, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Payment mix" description="How customers paid">
            @if ($paymentMix->isEmpty())
                <x-ui.empty-state icon="money" title="No payments yet" description="Payment methods appear once sales are recorded." />
            @else
                <ul class="space-y-3">
                    @foreach ($paymentMix as $row)
                        @php($label = match ($row->payment_method) { 'card' => 'Card', 'bank' => 'Bank transfer', 'mobile' => 'Mobile money', default => 'Cash' })
                        <li class="rounded-lg border border-slate-100 bg-slate-50/70 px-4 py-3">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $label }}</p>
                                    <p class="text-xs text-slate-500">{{ number_format((int) $row->sales_count) }} transaction(s)</p>
                                </div>
                                <p class="text-sm font-bold text-slate-900">${{ number_format((float) $row->revenue, 2) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-ui.card title="Sales by employee" description="Top performers in the selected range">
            @if ($salesByEmployee->isEmpty())
                <x-ui.empty-state icon="users" title="No employee sales" description="Performance appears once sales are recorded." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($salesByEmployee as $row)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $row->seller?->name ?? 'Deleted user' }}</p>
                                <p class="text-xs text-slate-500">{{ number_format((int) $row->sales_count) }} sale(s)</p>
                            </div>
                            <p class="shrink-0 text-sm font-bold text-slate-900">${{ number_format((float) $row->revenue, 2) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card title="Sales by branch" description="Branch contribution">
            @if ($salesByBranch->isEmpty())
                <x-ui.empty-state icon="chart" title="No branch sales" description="Branch performance appears once sales are recorded." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($salesByBranch as $row)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $row->branch?->name ?? 'Deleted branch' }}</p>
                                <p class="text-xs text-slate-500">{{ number_format((int) $row->sales_count) }} sale(s)</p>
                            </div>
                            <p class="shrink-0 text-sm font-bold text-slate-900">${{ number_format((float) $row->revenue, 2) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
