<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendTestMailRequest;
use App\Mail\TestMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends a diagnostic email so administrators can verify the mail transport
 * without running a full agreement through the workflow.
 *
 * The message is sent synchronously (not queued) so SMTP/transport failures
 * are returned to the caller immediately.
 */
class MailTestController extends Controller
{
    public function send(SendTestMailRequest $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor || ! $actor->isAdmin()) {
            abort(403, 'Only administrators can send test emails.');
        }

        $data = $request->validated();

        $recipient = trim((string) ($data['email'] ?? $actor->email));
        $subject = trim((string) ($data['subject'] ?? ''));
        $body = trim((string) ($data['message'] ?? ''));

        if ($subject === '') {
            $subject = 'Agreement Hub test email';
        }

        if ($body === '') {
            $body = 'This is a test email from the agreement portal.';
        }

        $diagnostics = $this->diagnostics($recipient, $subject);

        try {
            Mail::to($recipient)->send(new TestMail($subject, $body));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The test email could not be sent.',
                'error' => $exception->getMessage(),
                'data' => $diagnostics,
            ], 500);
        }

        return response()->json([
            'message' => 'Test email sent to '.$recipient.'.',
            'data' => $diagnostics,
        ]);
    }

    /**
     * Non-sensitive transport information, useful when debugging a mail server.
     *
     * @return array<string, mixed>
     */
    private function diagnostics(string $recipient, string $subject): array
    {
        $mailer = (string) config('mail.default');
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');

        $from = $fromAddress;

        if ($fromAddress && $fromName) {
            $from = $fromName.' <'.$fromAddress.'>';
        }

        return [
            'to' => $recipient,
            'subject' => $subject,
            'mailer' => $mailer,
            'from' => $from,
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
