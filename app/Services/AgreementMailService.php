<?php

namespace App\Services;

use App\Mail\AgreementCompletedMail;
use App\Mail\AgreementPendingApprovalMail;
use App\Mail\AgreementRejectedMail;
use App\Mail\AgreementRenewalReminderMail;
use App\Mail\AgreementReturnedMail;
use App\Mail\AgreementStageApprovedMail;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Sends the contract workflow notifications to the agreement owner.
 *
 * The workflow service should call sendCompleted() once the final approver
 * signs off, and sendRejected() whenever an approver rejects with comments.
 *
 * The accepted payload mirrors both the Laravel agreement resource and the
 * frontend Agreement type (tenure_start, purpose, employee, ...), so either
 * shape can be passed in without mapping in the controller.
 */
class AgreementMailService
{
    private const TENURE_LABELS = [
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
        'one_time' => 'One-time',
    ];

    /**
     * Final approval: the owner gets the confirmation and legal gets the same
     * contract so they can upload the countersigned copy.
     *
     * @param  array<string, mixed>  $completion  optional ['comments' => ?, 'approved_by' => ?]
     */
    public function sendCompleted(array $agreement, array $completion = []): void
    {
        $details = $this->normalise($agreement);

        $comments = $this->nullableString($completion['comments'] ?? $agreement['comments'] ?? null);
        $approvedBy = $this->nullableString($completion['approved_by'] ?? $agreement['approved_by'] ?? null);

        $recipientEmails = [];

        $userEmail = $details['user_email'];
        $recipientEmails[] = $userEmail;

        $legalEmail = $this->nullableString($agreement['legal_email'] ?? null);

        // Always also send to shinichiro.cmja.osada@misumi.co.jp when mail comes to legal
        $shinichiroEmail = 'shinichiro.cmja.osada@misumi.co.jp';

        if ($legalEmail !== null && strcasecmp($legalEmail, $userEmail) !== 0) {
            Mail::to($legalEmail, 'Legal Team')
                ->cc($shinichiroEmail)
                ->queue(new AgreementCompletedMail($details, $comments, $approvedBy, 'legal'));

            // Also send directly to shinichiro if not already in the loop
            if (!in_array($shinichiroEmail, [$userEmail, $legalEmail])) {
                Mail::to($shinichiroEmail)->queue(new AgreementCompletedMail($details, $comments, $approvedBy, 'legal'));
            }
        } else {
            // If no legal email or it's the same as user, just send to shinichiro
            if (!in_array($shinichiroEmail, [$userEmail])) {
                Mail::to($shinichiroEmail)->queue(new AgreementCompletedMail($details, $comments, $approvedBy, 'legal'));
            }
        }

        // Also send to user's email (already done above)
        Mail::to($userEmail, $details['user_name'])
            ->queue(new AgreementCompletedMail($details, $comments, $approvedBy));
    }

    /**
     * Renewal reminder sent 90, 60 and 30 days before the agreement expires.
     */
    public function sendRenewalReminder(array $agreement, int $daysRemaining): void
    {
        $details = $this->normalise($agreement);

        Mail::to($details['user_email'], $details['user_name'])
            ->queue(new AgreementRenewalReminderMail(
                $details,
                $daysRemaining,
                $details['tenure_end'] ?? null,
            ));
    }

    public function sendStageApproved(array $agreement, array $approval): void
    {
        $details = $this->normalise($agreement);

        $approvedBy = trim((string) ($approval['approved_by'] ?? ''));
        if ($approvedBy === '') {
            throw new InvalidArgumentException('The approving user is required.');
        }

        $approvedAt = $this->formatDateTime($approval['approved_at'] ?? null);

        Mail::to($details['user_email'], $details['user_name'])
            ->queue(new AgreementStageApprovedMail(
                $details,
                $approvedBy,
                $this->nullableString($approval['approved_by_role'] ?? null),
                trim((string) ($approval['next_stage_label'] ?? 'Pending next approval')),
                $this->nullableString($approval['comments'] ?? null),
                $approvedAt ?? Carbon::now()->format('d M Y, h:i A'),
            ));
    }

    public function sendPendingApproval(
        array $agreement,
        string $approverEmail,
        string $approverName,
        string $stageLabel,
        string $approveUrl,
        string $rejectUrl,
        ?string $comments = null,
        ?string $previousApprover = null,
        bool $resubmitted = false
    ): void {
        $details = $this->normalise($agreement);

        Mail::to($approverEmail, $approverName)
            ->queue(new AgreementPendingApprovalMail(
                $details,
                $approverName,
                $stageLabel,
                $approveUrl,
                $rejectUrl,
                $this->nullableString($comments),
                $this->nullableString($previousApprover),
                $resubmitted,
            ));
    }

    public function sendRejected(array $agreement, array $rejection): void
    {
        $details = $this->normalise($agreement);

        $rejectedBy = trim((string) ($rejection['rejected_by'] ?? ''));
        $comments = trim((string) ($rejection['comments'] ?? ''));

        if ($rejectedBy === '') {
            throw new InvalidArgumentException('The rejecting approver is required.');
        }

        if ($comments === '') {
            throw new InvalidArgumentException('Rejection comments are required.');
        }

        $rejectedAt = $this->formatDateTime($rejection['rejected_at'] ?? null);

        Mail::to($details['user_email'], $details['user_name'])
            ->queue(new AgreementRejectedMail(
                $details,
                $rejectedBy,
                $this->nullableString($rejection['rejected_by_role'] ?? null),
                $comments,
                $rejectedAt ?? Carbon::now()->format('d M Y, h:i A'),
            ));
    }

    /**
     * Sent to the submitter when an approver sends the agreement back for edits.
     *
     * @param  array<string, mixed>  $return
     */
    public function sendReturnedForEdit(array $agreement, array $return): void
    {
        $details = $this->normalise($agreement);

        $returnedBy = trim((string) ($return['returned_by'] ?? ''));
        $comments = trim((string) ($return['comments'] ?? ''));

        if ($returnedBy === '') {
            throw new InvalidArgumentException('The approver returning the agreement is required.');
        }

        if ($comments === '') {
            throw new InvalidArgumentException('The reason for returning the agreement is required.');
        }

        $returnedAt = $this->formatDateTime($return['returned_at'] ?? null);

        Mail::to($details['user_email'], $details['user_name'])
            ->queue(new AgreementReturnedMail(
                $details,
                $returnedBy,
                $this->nullableString($return['returned_by_role'] ?? null),
                $comments,
                $returnedAt ?? Carbon::now()->format('d M Y, h:i A'),
            ));
    }

    /**
     * Produce the flat, view-friendly payload used by both mailables.
     */
    private function normalise(array $agreement): array
    {
        $employee = is_array($agreement['employee'] ?? null) ? $agreement['employee'] : [];

        $userName = trim((string) ($agreement['user_name'] ?? $employee['name'] ?? ''));
        $userEmail = trim((string) ($agreement['user_email'] ?? $employee['email'] ?? ''));

        if ($userEmail === '') {
            throw new InvalidArgumentException('The recipient email address is required.');
        }

        if ($userName === '') {
            $userName = $userEmail;
        }

        $tenureType = $this->nullableString($agreement['tenure_type'] ?? null);
        $agreementNo = trim((string) ($agreement['agreement_no'] ?? $agreement['contract_number'] ?? ''));
        $attachments = $this->normaliseAttachments($agreement);

        return [
            'agreement_no' => $agreementNo !== '' ? $agreementNo : 'N/A',
            'user_name' => $userName,
            'user_email' => $userEmail,
            'created_by' => $this->nullableString($agreement['created_by'] ?? $employee['name'] ?? null),
            'vendor_name' => $this->nullableString($agreement['vendor_name'] ?? null),
            'vendor_email' => $this->nullableString($agreement['vendor_email'] ?? null),
            'first_party' => $this->nullableString($agreement['first_party'] ?? $agreement['first_party_name'] ?? null),
            'second_party' => $this->nullableString($agreement['second_party'] ?? $agreement['vendor_name'] ?? null),
            'effective_from' => $this->formatDate($agreement['effective_from'] ?? $agreement['tenure_start'] ?? null),
            'tenure_end' => $this->formatDate($agreement['tenure_end'] ?? null),
            'contract_tenure' => $this->nullableString($agreement['contract_tenure'] ?? $agreement['tenure_label'] ?? null)
                ?? $this->tenureLabel($tenureType),
            'date_created' => $this->formatDate($agreement['date_created'] ?? $agreement['created_at'] ?? null),
            'remarks' => $this->nullableString($agreement['remarks'] ?? $agreement['purpose'] ?? null),
            'contract_type' => $this->nullableString($agreement['contract_type'] ?? null)
                ?? $this->tenureLabel($tenureType)
                ?? 'Contract',
            'attachments' => $attachments,
            'attachment_name' => $attachments === [] ? null : $attachments[0]['name'],
        ];
    }

    /**
     * Every stored document that should travel with the notification email.
     *
     * Accepts the list produced by AgreementWorkflowService::mailPayload()
     * (`attachments` => [[disk, path, name, mime, label], ...]) and the flat
     * `attachment_path` / `attachment_name` pair some API clients send.
     *
     * @param  array<string, mixed>  $agreement
     * @return array<int, array{disk: string, path: ?string, name: string, mime: ?string, label: string}>
     */
    private function normaliseAttachments(array $agreement): array
    {
        $defaultDisk = (string) config('agreement.disk', 'local');
        $files = [];

        foreach ((array) ($agreement['attachments'] ?? []) as $file) {
            if (is_string($file)) {
                $file = ['path' => $file];
            }

            if (! is_array($file)) {
                continue;
            }

            $path = $this->nullableString($file['path'] ?? null);
            $name = $this->nullableString($file['name'] ?? null);

            if ($path === null && $name === null) {
                continue;
            }

            $files[] = [
                'disk' => $this->nullableString($file['disk'] ?? null) ?? $defaultDisk,
                'path' => $path,
                'name' => $name ?? basename((string) $path),
                'mime' => $this->nullableString($file['mime'] ?? null),
                'label' => $this->nullableString($file['label'] ?? null) ?? 'Agreement attachment',
            ];
        }

        if ($files === []) {
            $path = $this->nullableString($agreement['attachment_path'] ?? null);
            $name = $this->nullableString($agreement['attachment_name'] ?? null);

            if ($path !== null || $name !== null) {
                $files[] = [
                    'disk' => $defaultDisk,
                    'path' => $path,
                    'name' => $name ?? basename((string) $path),
                    'mime' => null,
                    'label' => 'Agreement attachment',
                ];
            }
        }

        return $files;
    }

    private function tenureLabel(?string $tenureType): ?string
    {
        if ($tenureType === null) {
            return null;
        }

        return self::TENURE_LABELS[$tenureType] ?? ucfirst(str_replace('_', ' ', $tenureType));
    }

    private function formatDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('d M Y');
        }

        try {
            return Carbon::parse((string) $value)->format('d M Y');
        } catch (Throwable $exception) {
            return (string) $value;
        }
    }

    private function formatDateTime($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('d M Y, h:i A');
        }

        try {
            return Carbon::parse((string) $value)->format('d M Y, h:i A');
        } catch (Throwable $exception) {
            return (string) $value;
        }
    }

    private function nullableString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
