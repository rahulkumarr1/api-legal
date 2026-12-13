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
 * Sent to the next approver with direct Approve / Reject email action links.
 */
class AgreementPendingApprovalMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use BuildsAgreementSubject;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public string $approverName;

    public string $stageLabel;

    public string $approveUrl;

    public string $rejectUrl;

    public ?string $comments;

    public ?string $previousApprover;

    public bool $resubmitted;

    public function __construct(
        array $details,
        string $approverName,
        string $stageLabel,
        string $approveUrl,
        string $rejectUrl,
        ?string $comments = null,
        ?string $previousApprover = null,
        bool $resubmitted = false
    ) {
        $this->details = $details;
        $this->approverName = $approverName;
        $this->stageLabel = $stageLabel;
        $this->approveUrl = $approveUrl;
        $this->rejectUrl = $rejectUrl;
        $this->comments = $comments;
        $this->previousApprover = $previousApprover;
        $this->resubmitted = $resubmitted;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->agreementSubject('Action Required'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.pending-approval',
            text: 'emails.agreements.pending-approval-text',
            with: [
                'details' => $this->details,
                'approverName' => $this->approverName,
                'stageLabel' => $this->stageLabel,
                'approveUrl' => $this->approveUrl,
                'rejectUrl' => $this->rejectUrl,
                'comments' => $this->comments,
                'previousApprover' => $this->previousApprover,
                'resubmitted' => $this->resubmitted,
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
