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
 * Sent to the agreement owner when an intermediate approver approves the agreement.
 */
class AgreementStageApprovedMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use BuildsAgreementSubject;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public string $approvedBy;

    public ?string $approvedByRole;

    public string $nextStageLabel;

    public ?string $comments;

    public string $approvedAt;

    public function __construct(
        array $details,
        string $approvedBy,
        ?string $approvedByRole,
        string $nextStageLabel,
        ?string $comments,
        string $approvedAt
    ) {
        $this->details = $details;
        $this->approvedBy = $approvedBy;
        $this->approvedByRole = $approvedByRole;
        $this->nextStageLabel = $nextStageLabel;
        $this->comments = $comments;
        $this->approvedAt = $approvedAt;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->agreementSubject('Stage Approved'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.stage-approved',
            text: 'emails.agreements.stage-approved-text',
            with: [
                'details' => $this->details,
                'approvedBy' => $this->approvedBy,
                'approvedByRole' => $this->approvedByRole,
                'nextStageLabel' => $this->nextStageLabel,
                'comments' => $this->comments,
                'approvedAt' => $this->approvedAt,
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
