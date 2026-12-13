<?php

namespace App\Mail;

use App\Mail\Concerns\AttachesAgreementFiles;
use App\Mail\Concerns\BuildsAgreementSubject;
use App\Mail\Concerns\EmbedsLegalLogo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the agreement owner when any approver rejects the contract.
 */
class AgreementRejectedMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use BuildsAgreementSubject;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public string $rejectedBy;

    public ?string $rejectedByRole;

    public string $comments;

    public string $rejectedAt;

    public function __construct(
        array $details,
        string $rejectedBy,
        ?string $rejectedByRole,
        string $comments,
        string $rejectedAt
    ) {
        $this->details = $details;
        $this->rejectedBy = $rejectedBy;
        $this->rejectedByRole = $rejectedByRole;
        $this->comments = $comments;
        $this->rejectedAt = $rejectedAt;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->agreementSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.rejected',
            text: 'emails.agreements.rejected-text',
            with: [
                'details' => $this->details,
                'rejectedBy' => $this->rejectedBy,
                'rejectedByRole' => $this->rejectedByRole,
                'comments' => $this->comments,
                'rejectedAt' => $this->rejectedAt,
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
