<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Mail\TicketCreatedMail;
use App\Mail\TicketReplyMail;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $this->customer($request);
        $status = (string) $request->string('status');

        $tickets = $customer->supportTickets()
            ->withCount('replies')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('customer.tickets.index', [
            'customer' => $customer,
            'tickets' => $tickets,
            'status' => $status,
            'openCount' => $customer->supportTickets()->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_PENDING])->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', SupportTicket::class);

        return view('customer.tickets.create', [
            'customer' => $this->customer($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', SupportTicket::class);

        $customer = $this->customer($request);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'in:'.implode(',', SupportTicket::PRIORITIES)],
        ]);

        $ticket = $customer->supportTickets()->create([
            'created_by' => $request->user()->id,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'priority' => $data['priority'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        ActivityLog::record('ticket.created', 'Support ticket opened.', $ticket);

        $this->notifySupport(new TicketCreatedMail($ticket));

        return redirect()
            ->route('customer.tickets.show', $ticket)
            ->with('success', 'Your support ticket has been opened.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load(['replies' => fn ($query) => $query
            ->where('is_internal', false)
            ->with('user')
            ->oldest()]);

        return view('customer.tickets.show', [
            'customer' => $this->customer($request),
            'ticket' => $ticket,
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $reply = $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_internal' => false,
        ]);

        if ($ticket->isClosed()) {
            $ticket->update([
                'status' => SupportTicket::STATUS_OPEN,
                'resolved_at' => null,
            ]);
        }

        ActivityLog::record('ticket.replied', 'Customer replied to support ticket.', $ticket);

        $reply->loadMissing('user');
        $this->notifySupport(new TicketReplyMail($ticket, $reply));

        return redirect()
            ->route('customer.tickets.show', $ticket)
            ->with('success', 'Your reply was sent.');
    }

    public function close(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('view', $ticket);

        $ticket->update([
            'status' => SupportTicket::STATUS_CLOSED,
            'resolved_at' => now(),
        ]);

        return redirect()
            ->route('customer.tickets.show', $ticket)
            ->with('success', 'Ticket closed. You can reopen it by replying.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user()->customer()->first();

        abort_if(! $customer, 403, 'Your customer profile is not linked yet.');

        return $customer;
    }

    private function notifySupport(Mailable $mail): void
    {
        if (! Setting::ticketNotificationsEnabled()) {
            return;
        }

        $email = Setting::supportEmail();

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send($mail);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
