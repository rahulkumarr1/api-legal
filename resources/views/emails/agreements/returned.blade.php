<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contract returned for editing</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#b45309;padding:22px 28px;color:#ffffff;position:relative;">
                            {{-- Legal logo --}}
                            <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:28px;top:22px;width:40px;height:40px;">
                            <p style="margin:0 0 4px;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;opacity:.85;">{{ config('app.name') }}</p>
                            <h1 style="margin:0;font-size:20px;font-weight:600;">Contract returned for editing</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:15px;">Dear {{ $details['user_name'] }},</p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                                The contract below was sent back to you for changes during the approval process.
                                Please review the approver's comments, update the agreement and resubmit it.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:0 0 22px;">
                                <tr>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:40%;vertical-align:top;">Returned By</td>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">{{ $returnedBy }}@if ($returnedByRole) <span style="color:#6b7280;">({{ $returnedByRole }})</span>@endif</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:40%;vertical-align:top;">Returned At</td>
                                    <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">{{ $returnedAt }}</td>
                                </tr>
                            </table>

                            <div style="margin:0 0 22px;padding:16px 18px;background:#fffbeb;border-left:4px solid #b45309;border-radius:4px;">
                                <p style="margin:0 0 6px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#b45309;">What needs to change</p>
                                <p style="margin:0;font-size:14px;line-height:1.6;color:#78350f;">{!! nl2br(e($comments)) !!}</p>
                            </div>

                            @include('emails.agreements.partials.details', ['details' => $details])

                            <p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#4b5563;">
                                Open the agreement in the dashboard, apply the requested changes and resubmit it for approval.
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
