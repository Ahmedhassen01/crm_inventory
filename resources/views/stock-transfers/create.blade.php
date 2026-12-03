<x-layouts.app title="New stock transfer">
    <x-slot:header>
        <x-ui.page-header
            title="New stock transfer"
            description="Request a stock movement between branches. Stock moves when the transfer is completed."
        />
    </x-slot:header>

    @if ($fromBranches->isEmpty() || $toBranches->isEmpty() || $products->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="chart" title="Setup required" description="You need at least two active branches and an active product to create a transfer.">
                <x-slot:action>
                    <x-ui.button href="{{ route('stock-transfers.index') }}" size="sm" variant="secondary">Back to transfers</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <x-ui.card>
            <form method="POST" action="{{ route('stock-transfers.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <x-ui.select name="from_branch_id" label="From branch" required>
                        @foreach ($fromBranches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('from_branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="to_branch_id" label="To branch" required>
                        @foreach ($toBranches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('to_branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="product_id" label="Product" required>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} · {{ $product->sku }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.input name="quantity" label="Quantity" type="number" min="1" value="1" required />
                </div>

                <x-ui.textarea name="notes" label="Notes" rows="3" placeholder="Reason for the transfer, handling instructions or reference" />

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button type="submit">
                        <x-icon name="check" class="h-4 w-4" />
                        Create transfer
                    </x-ui.button>
                    <x-ui.button href="{{ route('stock-transfers.index') }}" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif
</x-layouts.app>
