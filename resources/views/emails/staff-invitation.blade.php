<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your invitation</title>
</head>
<body style="font-family: Arial, sans-serif; color: #334155; background: #f8fafc; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <div style="background: #0f172a; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0; font-size: 18px;">You are invited to {{ config('app.name') }}</h2>
        </div>

        <div style="padding: 24px;">
            <p>Hi <strong>{{ $user->name }}</strong>,</p>
            <p>
                An administrator created a <strong>{{ $user->roleLabel() }}</strong> account for you.
                Set your password to activate the account.
            </p>

            <p style="margin: 28px 0;">
                <a href="{{ $url }}"
                   style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; padding: 12px 20px; border-radius: 8px; font-weight: bold;">
                    Set my password
                </a>
            </p>

            <p style="font-size: 13px; color: #64748b;">
                This link expires in 7 days. If you were not expecting this invitation, you can ignore this email.
            </p>
        </div>
    </div>
</body>
</html>
