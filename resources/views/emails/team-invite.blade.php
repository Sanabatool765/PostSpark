<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You're invited to join {{ $invitation->team->name }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f9fafb; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f9fafb; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="padding:32px 32px 24px 32px; text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 16px auto;">
                                <tr>
                                    <td style="width:40px; height:40px; background-color:#4f46e5; border-radius:10px; text-align:center; vertical-align:middle; font-size:20px; font-weight:bold; color:#ffffff; line-height:40px;">P</td>
                                </tr>
                            </table>
                            <h1 style="margin:0; font-size:20px; color:#111827;">You're invited to join a team</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 32px 32px; text-align:center;">
                            <p style="margin:0 0 8px 0; font-size:15px; color:#4b5563; line-height:1.6;">
                                <strong>{{ $invitation->inviter->name ?? 'A team admin' }}</strong> has invited you to join
                            </p>
                            <p style="margin:0 0 24px 0; font-size:22px; font-weight:700; color:#4f46e5;">
                                {{ $invitation->team->name }}
                            </p>
                            <p style="margin:0 0 28px 0; font-size:14px; color:#6b7280; line-height:1.6;">
                                on PostSpark, where you'll be able to generate AI-powered social media posts together and share the team's credit pool.
                            </p>
                            <a href="{{ url('/dashboard') }}" style="display:inline-block; background-color:#4f46e5; color:#ffffff; text-decoration:none; font-weight:600; font-size:15px; padding:12px 28px; border-radius:8px;">
                                View Invitation
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px; background-color:#f9fafb; text-align:center; border-top:1px solid #f3f4f6;">
                            <p style="margin:0; font-size:12px; color:#9ca3af;">
                                You can accept or decline this invitation from your PostSpark dashboard. If you weren't expecting this, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
