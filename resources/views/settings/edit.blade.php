<x-layouts.app title="Settings">
    <x-slot:header>
        <x-ui.page-header
            title="Settings"
            description="Operational defaults used across inventory, CRM, invoicing and support."
        />
    </x-slot:header>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-ui.card title="Company & invoicing" description="Shown on invoices and customer-facing documents.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-ui.input name="company_name" label="Company name" :value="$settings['company_name']" required />
                <x-ui.input name="support_email" label="Support email" type="email" :value="$settings['support_email']" hint="Receives new ticket alerts." />
                <div class="md:col-span-2">
                    <x-ui.textarea name="invoice_footer" label="Invoice footer" rows="2" :value="$settings['invoice_footer']" hint="Closing message printed at the bottom of invoices." />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="CRM & inventory defaults" description="Thresholds used by dashboards, filters and stock screens.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <x-ui.input name="inactive_days" label="Inactive customer days" type="number" min="1" :value="$settings['inactive_days']" required hint="Customers with no purchase in this window are flagged inactive." />
                <x-ui.input name="low_stock_threshold" label="Low stock threshold" type="number" min="0" :value="$settings['low_stock_threshold']" required hint="Used on dashboards and the product catalog." />
                <x-ui.input name="default_reorder_level" label="Default reorder level" type="number" min="0" :value="$settings['default_reorder_level']" required hint="Applied when new inventory rows are created." />
            </div>
        </x-ui.card>

        <x-ui.card title="Support notifications" description="Control customer-facing ticket email alerts.">
            <x-ui.checkbox name="ticket_notifications" label="Email support and customers when tickets are opened or replied to" :checked="$settings['ticket_notifications']" />
        </x-ui.card>

        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button type="submit">
                <x-icon name="check" class="h-4 w-4" />
                Save settings
            </x-ui.button>
            <x-ui.button href="{{ route('admin.dashboard') }}" variant="ghost">Cancel</x-ui.button>
        </div>
    </form>
</x-layouts.app>
