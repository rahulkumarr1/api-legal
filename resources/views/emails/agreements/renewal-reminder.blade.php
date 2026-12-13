<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Renewal reminder</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#b45309;padding:22px 28px;color:#ffffff;position:relative;">
                            {{-- Legal logo --}}
                            <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:28px;top:22px;width:32px;height:32px;">
                            <p style="margin:0 0 4px;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;opacity:.85;">{{ config('app.name') }}</p>
                            <h1 style="margin:0;font-size:20px;font-weight:600;">Renewal reminder &mdash; {{ $daysRemaining }} days to expiry</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:15px;">Dear {{ $details['user_name'] }},</p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                                The agreement below is due to expire in <strong>{{ $daysRemaining }} days</strong>@if ($expiryDate) (on <strong>{{ $expiryDate }}</strong>)@endif.
                                Please review it and start the renewal process if you wish to continue the engagement.
                            </p>

                            @include('emails.agreements.partials.details', ['details' => $details])

                            <div style="margin:22px 0 0;padding:16px 18px;background:#fffbeb;border-left:4px solid #b45309;border-radius:4px;">
                                <p style="margin:0 0 6px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#b45309;">Action required</p>
                                <p style="margin:0;font-size:14px;line-height:1.6;color:#78350f;">
                                    Arrange the renewal before the expiry date to avoid a lapse in the agreement.
                                    If the agreement should not be renewed, no further action is needed.
                                </p>
                            </div>

                            <p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#4b5563;">
                                If you have any questions, please contact the legal team.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f9fafb;padding:16px 28px;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#6b7280;">
                                This is an automated message from {{ config('app.name') }}. Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
