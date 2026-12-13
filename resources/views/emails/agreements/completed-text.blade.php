@if (($audience ?? 'owner') === 'legal')
Dear Legal Team,

@else
Dear {{ $details['user_name'] }},

@endif
@if (($audience ?? 'owner') === 'legal')
The contract below has completed the approval workflow and is ready for the countersigned copy. Please sign the agreement and upload the signed copy against this record.
@else
We are pleased to inform you that the contract below has completed the approval process.
@endif

Please find the details for the contract approval request.

Contract Number: {{ $details['agreement_no'] }}
Created By: {{ $details['created_by'] ?: '—' }}
First Party: {{ $details['first_party'] ?: '—' }}
Second Party: {{ ($details['second_party'] ?? null) ?: '—' }}
Effective Date From: {{ $details['effective_from'] ?: '—' }}
Contract tenure: {{ $details['contract_tenure'] ?: '—' }}
Date Created: {{ $details['date_created'] ?: '—' }}
Remarks: {{ $details['remarks'] ?: '—' }}
Attachment: {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}
@if (filled($comments ?? null))

Final approver comment: {{ $comments }}
@if (filled($approvedBy ?? null))Approved By: {{ $approvedBy }}
@endif
@endif

This contract is now active. If you have any questions, please contact the legal team.

This is an automated message from {{ config('app.name') }}. Please do not reply to this email.
