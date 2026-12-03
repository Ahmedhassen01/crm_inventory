<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; color: #334155; }
        .card { border: 1px solid #e2e8f0; padding: 20px; border-radius: 8px; max-width: 620px; }
        .header { background: #0f172a; color: #fff; padding: 12px 16px; border-radius: 6px; }
        .label { color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; }
        .body { margin-top: 16px; white-space: pre-line; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h2 style="margin: 0;">New support ticket</h2>
        </div>

        <p>Hi team,</p>
        <p>A customer opened a new support ticket.</p>

        <p><span class="label">Ticket</span><br>{{ $ticket->ticket_number }}</p>
        <p><span class="label">Customer</span><br>{{ $ticket->customer?->name ?? 'Customer' }} ({{ $ticket->customer?->email }})</p>
        <p><span class="label">Subject</span><br>{{ $ticket->subject }}</p>
        <p><span class="label">Priority</span><br>{{ ucfirst($ticket->priority) }}</p>

        <div class="body">{{ $ticket->body }}</div>

        <p style="margin-top: 20px;">
            <a href="{{ route('tickets.show', $ticket) }}">Open this ticket in the support desk</a>
        </p>
    </div>
</body>
</html>
