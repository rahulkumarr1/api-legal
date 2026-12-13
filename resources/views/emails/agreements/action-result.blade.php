<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f3f4f6; color: #1f2937; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 32px auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px;">
        <h2 style="margin-top: 0; color: {{ $success ? '#166534' : '#991b1b' }};">{{ $title }}</h2>
        <p>{{ $message }}</p>
        @if($agreement)
            <p style="font-size: 14px; color: #6b7280;">
                Agreement: <strong>{{ $agreement->agreement_no }}</strong>
            </p>
        @endif
    </div>
</body>
</html>
