Dear {{ $details['user_name'] }},

The agreement below is due to expire in {{ $daysRemaining }} days @if ($expiryDate)(on {{ $expiryDate }}) @endif. Please review it and start the renewal process if you wish to continue the engagement.

Contract Number: {{ $details['agreement_no'] }}
Created By: {{ $details['created_by'] ?: '—' }}
First Party: {{ $details['first_party'] ?: '—' }}
Second Party: {{ ($details['second_party'] ?? null) ?: '—' }}
Effective Date From: {{ $details['effective_from'] ?: '—' }}
Expiry Date: {{ $expiryDate ?: '—' }}
Contract tenure: {{ $details['contract_tenure'] ?: '—' }}
Date Created: {{ $details['date_created'] ?: '—' }}
Remarks: {{ $details['remarks'] ?: '—' }}
Attachment: {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}

Action required: arrange the renewal before the expiry date to avoid a lapse in the agreement. If the agreement should not be renewed, no further action is needed.

If you have any questions, please contact the legal team.

This is an automated message from {{ config('app.name') }}. Please do not reply to this email.
