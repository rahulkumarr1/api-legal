<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;color:#1f2937;">
    @php
        $rows = [
            'Contract Number' => $details['agreement_no'] ?? null,
            'Created By' => $details['created_by'] ?? null,
            'First Party' => $details['first_party'] ?? null,
            'Second Party' => ($details['second_party'] ?? null) ?: ($details['vendor_name'] ?? null),
            'Effective Date From' => $details['effective_from'] ?? null,
            'Contract tenure' => $details['contract_tenure'] ?? null,
            'Date Created' => $details['date_created'] ?? null,
            'Remarks' => $details['remarks'] ?? null,
            'Attachment' => ($details['attachments'] ?? []) === []
                ? 'No attachment'
                : implode(', ', array_column($details['attachments'], 'name')),
        ];
    @endphp
    @foreach ($rows as $label => $value)
        <tr>
            <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:40%;vertical-align:top;">{{ $label }}</td>
            <td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">{!! filled($value) ? nl2br(e($value)) : '&mdash;' !!}</td>
        </tr>
    @endforeach
</table>
