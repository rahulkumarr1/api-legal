<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Agreement Approval Required</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; margin: 0; padding: 24px; background-color: #f9fafb;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px;">
        {{-- Legal logo --}}
        <img src="cid:legal_logo" alt="Legal" style="position:absolute;right:24px;top:24px;width:40px;height:40px;">
        <h2 style="margin-top: 0; color: #1e3a8a;">Agreement Approval Required</h2>
        <p>Hello {{ $approverName }},</p>
        <p>
            Agreement <strong>{{ $details['agreement_no'] }}</strong> is waiting for your action
            (<strong>{{ $stageLabel }}</strong>).
        </p>
        @if(!empty($resubmitted))
            <div style="background: #eff6ff; border-left: 4px solid #1e3a8a; padding: 12px 16px; margin: 16px 0;">
                This agreement was returned for changes and has now been resubmitted. It is pending your approval again.
            </div>
        @endif
        <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
            <tr><td style="padding: 6px 0; color: #6b7280;">Submitted By</td><td style="padding: 6px 0;">{{ $details['created_by'] ?? $details['user_name'] }}</td></tr>
            @if(!empty($details['first_party']) || !empty($details['second_party']))
                <tr><td style="padding: 6px 0; color: #6b7280;">First party</td><td style="padding: 6px 0;">{{ $details['first_party'] ?? '' }}</td></tr>
                <tr><td style="padding: 6px 0; color: #6b7280;">Second party</td><td style="padding: 6px 0;">{{ $details['second_party'] ?? '' }}</td></tr>
            @endif
            @if(!empty($details['contract_type']))
                <tr><td style="padding: 6px 0; color: #6b7280;">Contract Type</td><td style="padding: 6px 0;">{{ $details['contract_type'] }}</td></tr>
            @endif
            @if(!empty($details['effective_from']))
                <tr><td style="padding: 6px 0; color: #6b7280;">Effective From</td><td style="padding: 6px 0;">{{ $details['effective_from'] }}</td></tr>
            @endif
            @if(!empty($details['remarks']))
                <tr><td style="padding: 6px 0; color: #6b7280;">Remarks</td><td style="padding: 6px 0;">{{ $details['remarks'] }}</td></tr>
            @endif
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">Attachment</td>
                <td style="padding: 6px 0;">{{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}</td>
            </tr>
        </table>
        @if(!empty($comments))
            @php
                $commentLabel = !empty($resubmitted)
                    ? 'Why it was sent back'.($previousApprover ? ' ('.$previousApprover.')' : '')
                    : ($previousApprover ? 'Comment from '.$previousApprover : 'Comment from the previous approver');
            @endphp
            <div style="background: #f3f4f6; border-left: 4px solid #1e3a8a; padding: 12px 16px; margin: 16px 0;">
                <strong>{{ $commentLabel }}:</strong><br>
                {{ $comments }}
            </div>
        @endif
        <div style="margin: 24px 0;">
            <a href="{{ $approveUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; margin-right: 12px;">Approve</a>
            <a href="{{ $rejectUrl }}" style="display: inline-block; background-color: #dc2626; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold;">Reject</a>
        </div>
        <p style="font-size: 12px; color: #6b7280;">
            These links are valid for 7 days and are tied to your approver account.
        </p>
    </div>
</body>
</html>
