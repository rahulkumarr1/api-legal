<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $action === 'approve' ? 'Approve' : 'Reject' }} Agreement {{ $agreement->agreement_no }}</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f3f4f6; color: #1f2937; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 32px auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px;">
        <h2 style="margin-top: 0; color: {{ $action === 'approve' ? '#166534' : '#991b1b' }};">
            {{ $action === 'approve' ? 'Confirm Agreement Approval' : 'Confirm Agreement Rejection' }}
        </h2>
        <p style="margin-bottom: 16px;">
            Acting as <strong>{{ $user->name }}</strong> ({{ $user->role_label }})
        </p>

        @if(!empty($errorMessage))
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 14px; border-radius: 6px; margin-bottom: 16px;">
                {{ $errorMessage }}
            </div>
        @endif

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px;">
            <tr><td style="padding: 6px 0; color: #6b7280;">Agreement No</td><td style="padding: 6px 0;"><strong>{{ $agreement->agreement_no }}</strong></td></tr>
            <tr><td style="padding: 6px 0; color: #6b7280;">Submitted By</td><td style="padding: 6px 0;">{{ $agreement->employee?->name ?? 'N/A' }}</td></tr>
            <tr><td style="padding: 6px 0; color: #6b7280;">First party</td><td style="padding: 6px 0;">{{ $agreement->firstPartyLabel() }}</td></tr>
            @if($agreement->second_party || $agreement->vendor_name)
                <tr><td style="padding: 6px 0; color: #6b7280;">Second party</td><td style="padding: 6px 0;">{{ $agreement->second_party ?: $agreement->vendor_name }}</td></tr>
            @endif
            @if($agreement->purpose)
                <tr><td style="padding: 6px 0; color: #6b7280;">Purpose</td><td style="padding: 6px 0;">{{ $agreement->purpose }}</td></tr>
            @endif
        </table>

        <form method="POST" action="{{ $submitUrl }}">
            @csrf
            @if($requiresSignature)
                <div style="margin-bottom: 16px;">
                    <label for="signature" style="display: block; font-weight: bold; margin-bottom: 6px;">Electronic Signature *</label>
                    <input
                        id="signature"
                        name="signature"
                        type="text"
                        required
                        value="{{ old('signature', $user->name) }}"
                        style="width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;"
                    >
                </div>
            @endif

            <div style="margin-bottom: 20px;">
                <label for="comments" style="display: block; font-weight: bold; margin-bottom: 6px;">
                    {{ $action === 'reject' ? 'Rejection Reason *' : 'Comments (Optional)' }}
                </label>
                <textarea
                    id="comments"
                    name="comments"
                    rows="3"
                    @if($action === 'reject') required @endif
                    style="width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;"
                >{{ old('comments') }}</textarea>
            </div>

            <button
                type="submit"
                style="background: {{ $action === 'approve' ? '#16a34a' : '#dc2626' }}; color: #ffffff; border: none; padding: 12px 22px; border-radius: 6px; font-weight: bold; cursor: pointer;"
            >
                {{ $action === 'approve' ? 'Confirm Approval' : 'Confirm Rejection' }}
            </button>
        </form>
    </div>
</body>
</html>
