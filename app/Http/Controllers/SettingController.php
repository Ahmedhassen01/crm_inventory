<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        abort_unless(request()->user()?->isAdmin(), 403);

        return view('settings.edit', [
            'settings' => [
                'company_name' => Setting::companyName(),
                'support_email' => Setting::supportEmail(),
                'inactive_days' => Setting::inactiveDays(),
                'low_stock_threshold' => Setting::lowStockThreshold(),
                'default_reorder_level' => Setting::defaultReorderLevel(),
                'ticket_notifications' => Setting::ticketNotificationsEnabled(),
                'invoice_footer' => Setting::invoiceFooter(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'inactive_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'default_reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'ticket_notifications' => ['sometimes', 'boolean'],
        ]);

        Setting::set(Setting::COMPANY_NAME, $data['company_name']);
        Setting::set(Setting::SUPPORT_EMAIL, $data['support_email'] ?? null);
        Setting::set(Setting::INACTIVE_DAYS, $data['inactive_days']);
        Setting::set(Setting::LOW_STOCK_THRESHOLD, $data['low_stock_threshold']);
        Setting::set(Setting::DEFAULT_REORDER_LEVEL, $data['default_reorder_level']);
        Setting::set(Setting::INVOICE_FOOTER, $data['invoice_footer'] ?? null);
        Setting::set(Setting::TICKET_NOTIFICATIONS, $request->boolean('ticket_notifications'));

        ActivityLog::record('settings.updated', 'System settings updated.');

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Settings saved. Operational defaults now apply across the workspace.');
    }
}
