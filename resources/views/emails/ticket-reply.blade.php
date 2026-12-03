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
            <h2 style="margin: 0;">New reply on {{ $ticket->ticket_number }}</h2>
        </div>

        <p>Hello,</p>
        <p>
            @if ($toCustomer)
                Our support team replied to your ticket.
            @else
                {{ $reply->user?->name ?? 'A customer' }} replied to a support ticket.
            @endif
        </p>

        <p><span class="label">Subject</span><br>{{ $ticket->subject }}</p>
        <p><span class="label">From</span><br>{{ $reply->user?->name ?? 'Support' }}</p>

        <div class="body">{{ $reply->body }}</div>

        <p style="margin-top: 20px;">
            @if ($toCustomer)
                <a href="{{ route('customer.tickets.show', $ticket) }}">View the conversation</a>
            @else
                <a href="{{ route('tickets.show', $ticket) }}">Open this ticket in the support desk</a>
            @endif
        </p>
    </div>
</body>
</html>
