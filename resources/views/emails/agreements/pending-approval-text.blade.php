Agreement Approval Required

Hello {{ $approverName }},

Agreement {{ $details['agreement_no'] }} is waiting for your action ({{ $stageLabel }}).
@if(!empty($resubmitted))

This agreement was returned for changes and has now been resubmitted. It is pending your approval again.
@endif

Submitted By: {{ $details['created_by'] ?? $details['user_name'] }}
@if(!empty($details['first_party']))First party: {{ $details['first_party'] }}
@endif
@if(!empty($details['second_party']))Second party: {{ $details['second_party'] }}
@endif
@if(!empty($details['remarks']))Remarks: {{ $details['remarks'] }}
@endif
Attachment: {{ collect($details['attachments'] ?? [])->pluck('name')->implode(', ') ?: 'No attachment' }}
@if(!empty($comments))
@php
    $commentLabel = !empty($resubmitted)
        ? 'Why it was sent back'.($previousApprover ? ' ('.$previousApprover.')' : '')
        : ($previousApprover ? 'Comment from '.$previousApprover : 'Comment from the previous approver');
@endphp

{{ $commentLabel }}:
{{ $comments }}
@endif

Approve: {{ $approveUrl }}
Reject: {{ $rejectUrl }}
