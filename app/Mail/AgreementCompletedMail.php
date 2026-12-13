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
 * Sent once every approver has signed off.
 *
 * The owner gets the confirmation mail; legal gets the same payload flagged
 * with audience "legal" so the body asks for the countersigned copy.
 */
class AgreementCompletedMail extends Mailable implements ShouldQueue
{
    use AttachesAgreementFiles;
    use BuildsAgreementSubject;
    use EmbedsLegalLogo;
    use Queueable;
    use SerializesModels;

    public array $details;

    public ?string $comments;

    public ?string $approvedBy;

    public string $audience;

    public function __construct(
        array $details,
        ?string $comments = null,
        ?string $approvedBy = null,
        string $audience = 'owner'
    ) {
        $this->details = $details;
        $this->comments = $comments;
        $this->approvedBy = $approvedBy;
        $this->audience = $audience;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->audience === 'legal'
                ? $this->agreementSubject('Signed Copy Required')
                : $this->agreementSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.agreements.completed',
            text: 'emails.agreements.completed-text',
            with: [
                'details' => $this->details,
                'comments' => $this->comments,
                'approvedBy' => $this->approvedBy,
                'audience' => $this->audience,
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
