<?php

namespace App\Http\Controllers;

use App\Mail\TicketReplyMail;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SupportTicket::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');
        $priority = (string) $request->string('priority');

        $base = SupportTicket::query()
            ->when($user->isManager(), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->where('assigned_to', $user->id)
                        ->orWhereHas('customer', function ($query) use ($user) {
                            $query->whereNull('assigned_user_id')
                                ->orWhereHas('assignedEmployee', fn ($query) => $query->where('branch_id', $user->branch_id));
                        });
                });
            });

        $tickets = (clone $base)
            ->with(['customer', 'assignee'])
            ->withCount('replies')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('subject', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($priority !== '', fn ($query) => $query->where('priority', $priority))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('support.index', [
            'tickets' => $tickets,
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'openCount' => (clone $base)->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_PENDING])->count(),
            'urgentCount' => (clone $base)->where('status', '!=', SupportTicket::STATUS_CLOSED)->where('priority', SupportTicket::PRIORITY_URGENT)->count(),
            'resolvedCount' => (clone $base)->where('status', SupportTicket::STATUS_RESOLVED)->count(),
        ]);
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'customer.assignedEmployee',
            'creator',
            'assignee',
            'replies.user',
        ]);

        return view('support.show', [
            'ticket' => $ticket,
            'assignees' => $this->assignees($request->user()),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $reply = $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_internal' => $request->user()->isAdmin() && $request->boolean('is_internal'),
        ]);

        if ($ticket->status === SupportTicket::STATUS_OPEN) {
            $ticket->update(['status' => SupportTicket::STATUS_PENDING]);
        }

        if (! $reply->is_internal && Setting::ticketNotificationsEnabled()) {
            $email = $ticket->customer?->email;

            if ($email) {
                try {
                    $ticket->loadMissing('customer');
                    $reply->loadMissing('user');
                    Mail::to($email)->send(new TicketReplyMail($ticket, $reply, true));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        ActivityLog::record('ticket.replied', 'Support ticket replied to.', $ticket);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Reply added to the ticket.');
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', SupportTicket::STATUSES)],
            'priority' => ['required', 'in:'.implode(',', SupportTicket::PRIORITIES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $assigneeId = $data['assigned_to'] ?? null;

        if ($request->user()->isManager() && $assigneeId) {
            $assignee = User::findOrFail($assigneeId);

            if ((int) $assignee->branch_id !== (int) $request->user()->branch_id) {
                abort(403, 'You can only assign tickets to staff in your branch.');
            }
        }

        $resolved = in_array($data['status'], [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true);

        $ticket->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to' => $assigneeId,
            'resolved_at' => $resolved ? ($ticket->resolved_at ?? now()) : null,
        ]);

        ActivityLog::record('ticket.updated', 'Support ticket updated.', $ticket, [
            'status' => $ticket->status,
            'priority' => $ticket->priority,
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Ticket updated.');
    }

    private function assignees(User $actor)
    {
        return User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_EMPLOYEE])
            ->where('status', User::STATUS_ACTIVE)
            ->when($actor->isManager(), fn ($query) => $query->where('branch_id', $actor->branch_id))
            ->orderBy('name')
            ->get();
    }
}
