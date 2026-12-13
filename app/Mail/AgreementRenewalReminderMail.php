<?php

namespace App\Mail;

use App\Mail\Concerns\AttachesAgreementFiles;
use App\Mail\Concerns\EmbedsLegalLogo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Reminder sent to the agreement owner 90, 60 and 30 days before the
 * agreement's tenure end date, so the renewal can be started in time.
 */
class AgreementRenewalReminderMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public int $daysRemaining;

    public ?string $expiryDate;

    public function __construct(array $details, int $daysRemaining, ?string $expiryDate = null)
    {
        $this->details = $details;
        $this->daysRemaining = $daysRemaining;
        $this->expiryDate = $expiryDate;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(
                'Renewal Reminder: %d days left | Contract Number | %s',
                $this->daysRemaining,
                $this->details['agreement_no'] ?? 'N/A',
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.renewal-reminder',
            text: 'emails.agreements.renewal-reminder-text',
            with: [
                'details' => $this->details,
                'daysRemaining' => $this->daysRemaining,
                'expiryDate' => $this->expiryDate,
            ],
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return $this->agreementAttachments();
    }
}
