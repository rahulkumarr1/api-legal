Dear {{ $details['user_name'] }},

We regret to inform you that the contract below was rejected during the approval process.

Please review the approver's comments and the contract details.

Rejected By: {{ $rejectedBy }}@if ($rejectedByRole) ({{ $rejectedByRole }})@endif
Rejected At: {{ $rejectedAt }}
Rejection comments: {{ $comments }}

Contract Number: {{ $details['agreement_no'] }}
Created By: {{ $details['created_by'] ?: '—' }}
First Party: {{ $details['first_party'] ?: '—' }}
Second Party: {{ ($details['second_party'] ?? null) ?: '—' }}
Effective Date From: {{ $details['effective_from'] ?: '—' }}
Contract tenure: {{ $details['contract_tenure'] ?: '—' }}
Date Created: {{ $details['date_created'] ?: '—' }}
Remarks: {{ $details['remarks'] ?: '—' }}

You can update the contract and resubmit it for approval, or contact the approver if you need further information.

This is an automated message from {{ config('app.name') }}. Please do not reply to this email.
