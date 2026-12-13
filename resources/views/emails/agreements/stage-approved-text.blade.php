Agreement Stage Approved

Hello {{ $details['user_name'] }},

Your agreement {{ $details['agreement_no'] }} was approved by {{ $approvedBy }}@if($approvedByRole) ({{ $approvedByRole }})@endif on {{ $approvedAt }}.

Current status: {{ $nextStageLabel }}
@if(!empty($comments))

Comments:
{{ $comments }}
@endif

First Party: {{ $details['first_party'] ?: '—' }}
Second Party: {{ ($details['second_party'] ?? null) ?: '—' }}
Remarks: {{ $details['remarks'] ?: '—' }}
Attachment: {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}
