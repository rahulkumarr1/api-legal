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
 * Sent to the submitter when an approver sends the agreement back for editing.
 */
class AgreementReturnedMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use BuildsAgreementSubject;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public string $returnedBy;

    public ?string $returnedByRole;

    public string $comments;

    public string $returnedAt;

    public function __construct(
        array $details,
        string $returnedBy,
        ?string $returnedByRole,
        string $comments,
        string $returnedAt
    ) {
        $this->details = $details;
        $this->returnedBy = $returnedBy;
        $this->returnedByRole = $returnedByRole;
        $this->comments = $comments;
        $this->returnedAt = $returnedAt;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->agreementSubject('Edit Required'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.returned',
            text: 'emails.agreements.returned-text',
            with: [
                'details' => $this->details,
                'returnedBy' => $this->returnedBy,
                'returnedByRole' => $this->returnedByRole,
                'comments' => $this->comments,
                'returnedAt' => $this->returnedAt,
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
