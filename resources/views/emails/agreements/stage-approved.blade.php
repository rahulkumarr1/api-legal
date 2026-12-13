<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Agreement Stage Approved</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; margin: 0; padding: 24px; background-color: #f9fafb;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px;">
        {{-- Legal logo --}}
        <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:24px;top:24px;width:40px;height:40px;">
        <h2 style="margin-top: 0; color: #065f46;">Agreement Stage Approved</h2>
        <p>Hello {{ $details['user_name'] }},</p>
        <p>
            Your agreement <strong>{{ $details['agreement_no'] }}</strong> was approved by
            <strong>{{ $approvedBy }}</strong>@if($approvedByRole) ({{ $approvedByRole }})@endif
            on {{ $approvedAt }}.
        </p>
        <p>
            Current status: <strong>{{ $nextStageLabel }}</strong>.
        </p>
        @if(!empty($comments))
            <div style="background: #f3f4f6; border-left: 4px solid #10b981; padding: 12px 16px; margin: 16px 0;">
                <strong>Comments:</strong><br>
                {{ $comments }}
            </div>
        @endif
        <table style="width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 14px;">
            @if(!empty($details['first_party']) || !empty($details['second_party']))
                <tr><td style="padding: 6px 0; color: #6b7280;">First party</td><td style="padding: 6px 0;">{{ $details['first_party'] ?? '' }}</td></tr>
                <tr><td style="padding: 6px 0; color: #6b7280;">Second party</td><td style="padding: 6px 0;">{{ $details['second_party'] ?? '' }}</td></tr>
            @endif
            @if(!empty($details['contract_type']))
                <tr><td style="padding: 6px 0; color: #6b7280;">Contract Type</td><td style="padding: 6px 0;">{{ $details['contract_type'] }}</td></tr>
            @endif
            @if(!empty($details['remarks']))
                <tr><td style="padding: 6px 0; color: #6b7280;">Remarks</td><td style="padding: 6px 0;">{{ $details['remarks'] }}</td></tr>
            @endif
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">Attachment</td>
                <td style="padding: 6px 0;">
                    {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
