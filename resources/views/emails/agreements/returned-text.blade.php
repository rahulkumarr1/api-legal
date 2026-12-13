Dear {{ $details['user_name'] }},

The contract below was sent back to you for changes during the approval process.
Please review the approver's comments, update the agreement and resubmit it.

Returned By: {{ $returnedBy }}@if ($returnedByRole) ({{ $returnedByRole }})@endif
Returned At: {{ $returnedAt }}
What needs to change: {{ $comments }}

Contract Number: {{ $details['agreement_no'] }}
Created By: {{ $details['created_by'] ?: '—' }}
First Party: {{ $details['first_party'] ?: '—' }}
Second Party: {{ ($details['second_party'] ?? null) ?: '—' }}
Effective Date From: {{ $details['effective_from'] ?: '—' }}
Contract tenure: {{ $details['contract_tenure'] ?: '—' }}
Date Created: {{ $details['date_created'] ?: '—' }}
Remarks: {{ $details['remarks'] ?: '—' }}
Attachment: {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}

Open the agreement in the dashboard, apply the requested changes and resubmit it for approval.

This is an automated message from {{ config('app.name') }}. Please do not reply to this email.
