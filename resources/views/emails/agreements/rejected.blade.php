<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contract Rejected</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#b91c1c;padding:22px 28px;color:#ffffff;position:relative;">
                            {{-- Legal logo --}}
                            <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:28px;top:22px;width:40px;height:40px;">
                            <p style="margin:0 0 4px;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;opacity:.85;">{{ config('app.name') }}</p>
                            <h1 style="margin:0;font-size:20px;font-weight:600;">Contract rejected</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:15px;">Dear {{ $details['user_name'] }},</p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                                We regret to inform you that the contract below was rejected during the approval process.
                                Please review the approver's comments and the contract details.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:0 0 22px;">
                                <tr>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:40%;vertical-align:top;">Rejected By</td>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">{{ $rejectedBy }}@if ($rejectedByRole) <span style="color:#6b7280;">({{ $rejectedByRole }})</span>@endif</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:40%;vertical-align:top;">Rejected At</td>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">{{ $rejectedAt }}</td>
                                </tr>
                            </table>

                            <div style="margin:0 0 22px;padding:16px 18px;background:#fef2f2;border-left:4px solid #b91c1c;border-radius:4px;">
                                <p style="margin:0 0 6px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#b91c1c;">Rejection comments</p>
                                <p style="margin:0;font-size:14px;line-height:1.6;color:#7f1d1d;">{!! nl2br(e($comments)) !!}</p>
                            </div>

                            @include('emails.agreements.partials.details', ['details' => $details])

                            <p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#4b5563;">
                                You can update the contract and resubmit it for approval, or contact the approver if you need further information.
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
