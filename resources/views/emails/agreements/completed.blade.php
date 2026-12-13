<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($audience ?? 'owner') === 'legal' ? 'Signed copy required' : 'Contract approved' }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#0f766e;padding:22px 28px;color:#ffffff;position:relative;">
                            {{-- Legal logo --}}
                            <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:28px;top:22px;width:40px;height:40px;">
                            <p style="margin:0 0 4px;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;opacity:.85;">{{ config('app.name') }}</p>
                            <h1 style="margin:0;font-size:20px;font-weight:600;">{{ ($audience ?? 'owner') === 'legal' ? 'Contract approved &mdash; signed copy required' : 'Contract approved' }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            @if (($audience ?? 'owner') === 'legal')
                                <p style="margin:0 0 16px;font-size:15px;">Dear Legal Team,</p>
                                <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                                    The contract below has completed the approval workflow and is ready for the countersigned copy.
                                    Please sign the agreement and upload the signed copy against this record.
                                </p>
                            @else
                                <p style="margin:0 0 16px;font-size:15px;">Dear {{ $details['user_name'] }},</p>
                                <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                                    We are pleased to inform you that the contract below has completed the approval process.
                                    Please find the details for the contract approval request.
                                </p>
                            @endif

                            @include('emails.agreements.partials.details', ['details' => $details])

                            @if (filled($comments ?? null))
                                <div style="margin:22px 0 0;padding:16px 18px;background:#f0fdf4;border-left:4px solid #0f766e;border-radius:4px;">
                                    <p style="margin:0 0 6px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#0f766e;">Final approver comment</p>
                                    <p style="margin:0;font-size:14px;line-height:1.6;color:#134e4a;">{!! nl2br(e($comments ?? '')) !!}</p>
                                    @if (filled($approvedBy ?? null))
                                        <p style="margin:8px 0 0;font-size:12px;color:#6b7280;">Approved by {{ $approvedBy }}</p>
                                    @endif
                                </div>
                            @endif

                            <p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#4b5563;">
                                @if (($audience ?? 'owner') === 'legal')
                                    This contract is now active and needs the signed copy uploaded before it is closed out.
                                    If you have any questions, please contact the requesting department.
                                @else
                                    This contract is now active. If you have any questions, please contact the legal team.
                                @endif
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
