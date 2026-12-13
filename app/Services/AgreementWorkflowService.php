<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\ApprovalAction;
use App\Enums\SignatureMode;
use App\Enums\UserRole;
use App\Models\Agreement;
use App\Models\AgreementApproval;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AgreementWorkflowService
{
    public function __construct(private AgreementMailService $mail)
    {
    }

    /**
     * Create a submitted agreement or a saved draft.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $attachment, bool $draft = false): Agreement
    {
        $agreement = DB::transaction(function () use ($actor, $data, $draft) {
            $status = $draft
                ? AgreementStatus::SAVED_DRAFT
                : ($actor->role === UserRole::MANAGER
                    ? AgreementStatus::PENDING_DIRECTOR
                    : AgreementStatus::PENDING_MANAGER);

            $agreement = Agreement::create([
                'agreement_no' => 'TMP-'.Str::uuid(),
                'user_id' => $actor->id,
                'manager_id' => $data['manager_id'] ?? ($actor->role === UserRole::MANAGER ? $actor->id : null),
                'director_id' => $data['director_id'] ?? null,
                'legal_email' => $this->resolveRoleEmail(UserRole::LEGAL, 'agreement.legal_email'),
                'md_email' => $this->resolveRoleEmail(UserRole::MD, 'agreement.md_email'),
                'tenure_type' => $data['tenure_type'] ?? null,
                'tenure_start' => $data['tenure_start'] ?? null,
                'tenure_end' => $data['tenure_end'] ?? null,
                'termination_notice_days' => $data['termination_notice_days'] ?? null,
                'signature_mode' => $data['signature_mode'] ?? SignatureMode::VIRTUAL,
                'purpose' => $data['purpose'] ?? null,
                'first_party_name' => $this->firstPartyName(),
                'first_party_office' => $data['first_party_office'] ?? null,
                'second_party' => $data['second_party'] ?? null,
                'vendor_name' => $data['vendor_name'] ?? null,
                'vendor_email' => $data['vendor_email'] ?? null,
                'status' => $status,
                'submitted_at' => $draft ? null : now(),
            ]);

            $agreement->agreement_no = $this->makeAgreementNumber($agreement);
            $agreement->save();

            if (! $draft) {
                $this->recordApproval(
                    $agreement,
                    $actor,
                    ApprovalAction::SUBMITTED,
                    'Agreement submitted for approval.'
                );
            }

            return $agreement;
        });

        if ($attachment !== null) {
            $this->storeDocument($agreement, 'attachment', $attachment);
        }

        $fresh = $this->freshAgreement($agreement);

        if (! $draft) {
            $this->notifyNextApprover($fresh);
        }

        return $fresh;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(Agreement $agreement, User $actor, array $data, ?UploadedFile $attachment): Agreement
    {
        $this->assertCanEdit($agreement, $actor);

        if ($agreement->status !== AgreementStatus::SAVED_DRAFT) {
            throw ValidationException::withMessages([
                'agreement' => 'Only agreements saved as a draft can be edited this way.',
            ]);
        }

        $this->applyFormData($agreement, $data);
        $this->applyAttachmentChanges($agreement, $data, $attachment);

        return $this->freshAgreement($agreement);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitDraft(Agreement $agreement, User $actor, array $data, ?UploadedFile $attachment): Agreement
    {
        $this->assertCanEdit($agreement, $actor);

        if ($agreement->status !== AgreementStatus::SAVED_DRAFT) {
            throw ValidationException::withMessages([
                'agreement' => 'Only agreements saved as a draft can be submitted this way.',
            ]);
        }

        DB::transaction(function () use ($agreement, $actor, $data, $attachment) {
            $this->applyFormData($agreement, $data);
            $this->applyAttachmentChanges($agreement, $data, $attachment);

            $agreement->status = $actor->role === UserRole::MANAGER
                ? AgreementStatus::PENDING_DIRECTOR
                : AgreementStatus::PENDING_MANAGER;
            $agreement->submitted_at = now();
            $agreement->completed_at = null;
            $agreement->rejected_at = null;
            $agreement->save();

            $this->recordApproval(
                $agreement,
                $actor,
                ApprovalAction::SUBMITTED,
                'Draft submitted for approval.'
            );
        });

        $fresh = $this->freshAgreement($agreement);

        $this->notifyNextApprover($fresh);

        return $fresh;
    }

    /**
     * Update a returned agreement and restart the approval chain.
     *
     * @param  array<string, mixed>  $data
     */
    public function resubmit(Agreement $agreement, User $actor, array $data, ?UploadedFile $attachment): Agreement
    {
        $this->assertCanEdit($agreement, $actor);

        if ($agreement->status !== AgreementStatus::RETURNED_FOR_EDIT) {
            throw ValidationException::withMessages([
                'agreement' => 'Only agreements returned for editing can be resubmitted.',
            ]);
        }

        DB::transaction(function () use ($agreement, $actor, $data, $attachment) {
            $this->applyFormData($agreement, $data);
            $this->applyAttachmentChanges($agreement, $data, $attachment);

            $agreement->status = $actor->role === UserRole::MANAGER
                ? AgreementStatus::PENDING_DIRECTOR
                : AgreementStatus::PENDING_MANAGER;
            $agreement->submitted_at = now();
            $agreement->completed_at = null;
            $agreement->rejected_at = null;
            $agreement->save();

            $this->recordApproval(
                $agreement,
                $actor,
                ApprovalAction::RESUBMITTED,
                null
            );
        });

        $fresh = $this->freshAgreement($agreement);

        // The approver who sent it back has no other cue that the reworked agreement is
        // waiting again, so mail them the reason they gave alongside the new request.
        $returned = $fresh->approvals()
            ->where('action', ApprovalAction::RETURNED)
            ->with('approver')
            ->latest('acted_at')
            ->first();

        $this->notifyNextApprover(
            $fresh,
            $returned?->comments,
            $returned?->approver?->name,
            true
        );

        return $fresh;
    }

    public function approve(Agreement $agreement, User $actor, ?string $comments, ?string $signature): Agreement
    {
        $result = DB::transaction(function () use ($agreement, $actor, $comments, $signature) {
            $locked = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            $this->assertOpen($locked);
            $this->assertCanAct($locked, $actor);

            if ($locked->signature_mode === SignatureMode::VIRTUAL
                && trim((string) $signature) === '') {
                throw ValidationException::withMessages([
                    'signature' => 'Please provide your electronic signature before approving.',
                ]);
            }

            $this->recordApproval(
                $locked,
                $actor,
                ApprovalAction::APPROVED,
                $comments,
                $signature !== null && trim($signature) !== '' ? trim($signature) : null
            );

            $next = AgreementStatus::next($locked->status);
            $locked->status = $next;

            if ($next === AgreementStatus::APPROVED) {
                $locked->completed_at = now();
            }

            $locked->save();

            return $this->freshAgreement($locked);
        });

        if ($result->status === AgreementStatus::APPROVED) {
            $this->notifyCompleted($result, $actor, $comments);
        } else {
            $this->notifyStageApproved($result, $actor, $comments);
            $this->notifyNextApprover($result, $comments, $actor->name);
        }

        return $result;
    }

    public function reject(Agreement $agreement, User $actor, ?string $comments): Agreement
    {
        $result = DB::transaction(function () use ($agreement, $actor, $comments) {
            $locked = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            $this->assertOpen($locked);
            $this->assertCanAct($locked, $actor);

            $comments = trim((string) $comments);

            if ($comments === '') {
                throw ValidationException::withMessages([
                    'comments' => 'Please explain why the agreement is being rejected.',
                ]);
            }

            $this->recordApproval($locked, $actor, ApprovalAction::REJECTED, $comments);

            $locked->status = AgreementStatus::REJECTED;
            $locked->rejected_at = now();
            $locked->save();

            return $this->freshAgreement($locked);
        });

        $this->notifyRejected($result, $actor, (string) $comments);

        return $result;
    }

    public function returnForEdit(Agreement $agreement, User $actor, ?string $comments): Agreement
    {
        $result = DB::transaction(function () use ($agreement, $actor, $comments) {
            $locked = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

            $this->assertOpen($locked);

            if ($locked->status === AgreementStatus::RETURNED_FOR_EDIT) {
                throw ValidationException::withMessages([
                    'agreement' => 'This agreement is already with the submitter for editing.',
                ]);
            }

            $this->assertCanAct($locked, $actor);

            $comments = trim((string) $comments);

            if ($comments === '') {
                throw ValidationException::withMessages([
                    'comments' => 'Please explain what needs to change before resubmitting.',
                ]);
            }

            $this->recordApproval($locked, $actor, ApprovalAction::RETURNED, $comments);

            $locked->status = AgreementStatus::RETURNED_FOR_EDIT;
            $locked->save();

            return $this->freshAgreement($locked);
        });

        // The submitter must hear about it: this is their only cue to edit and resubmit.
        $this->notifyReturned($result, $actor, (string) $comments);

        return $result;
    }

    public function attachLegalDocument(Agreement $agreement, User $actor, UploadedFile $file): Agreement
    {
        if ($actor->role !== UserRole::LEGAL) {
            abort(403, 'Only the legal team can upload the legal review document.');
        }

        if ($agreement->status !== AgreementStatus::PENDING_LEGAL) {
            throw ValidationException::withMessages([
                'legal_document' => 'The legal review document can only be uploaded while the agreement is pending legal review.',
            ]);
        }

        $this->storeDocument($agreement, 'legal', $file);

        return $this->freshAgreement($agreement);
    }

    public function attachSignedFile(Agreement $agreement, User $actor, UploadedFile $file): Agreement
    {
        if ($actor->role !== UserRole::LEGAL && ! $actor->isAdmin()) {
            abort(403, 'Only legal and administrators can upload the signed agreement.');
        }

        if ($agreement->status !== AgreementStatus::APPROVED) {
            throw ValidationException::withMessages([
                'signed_file' => 'The signed agreement can only be uploaded after the approval workflow is complete.',
            ]);
        }

        $this->storeDocument($agreement, 'signed', $file);

        return $this->freshAgreement($agreement);
    }

    /**
     * The fixed name of our own legal entity, used whenever an agreement is
     * created without one (the form only asks for the office).
     */
    private function firstPartyName(): string
    {
        return (string) config('agreement.first_party.name', 'Misumi India Pvt Ltd');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mailPayload(Agreement $agreement): array
    {
        $agreement->loadMissing(['employee', 'manager', 'director']);

        return [
            'agreement_no' => $agreement->agreement_no,
            'user_name' => $agreement->employee?->name,
            'user_email' => $agreement->employee?->email,
            'created_by' => $agreement->employee?->name,
            'vendor_name' => $agreement->vendor_name,
            'vendor_email' => $agreement->vendor_email,
            'effective_from' => $agreement->tenure_start?->toDateString(),
            'tenure_end' => $agreement->tenure_end?->toDateString(),
            'contract_tenure' => $agreement->tenureLabel(),
            'contract_type' => $agreement->contractTypeLabel(),
            'tenure_type' => $agreement->tenure_type,
            'date_created' => $agreement->created_at?->toDateTimeString(),
            'remarks' => $agreement->purpose,
            'first_party' => $agreement->firstPartyLabel(),
            'second_party' => $agreement->second_party ?: $agreement->vendor_name,
            'legal_email' => $agreement->legal_email,
            'attachments' => $this->mailAttachments($agreement),
        ];
    }

    /**
     * Documents that travel with every notification email.
     *
     * @return array<int, array{disk: string, path: string, name: string, mime: ?string, label: string}>
     */
    private function mailAttachments(Agreement $agreement): array
    {
        $disk = (string) config('agreement.disk', 'local');

        $documents = [
            ['Agreement attachment', $agreement->attachment_path, $agreement->attachment_name],
            ['Legal review document', $agreement->legal_document_path, $agreement->legal_document_name],
            ['Signed agreement', $agreement->signed_file_path, $agreement->signed_file_name],
        ];

        $files = [];

        foreach ($documents as [$label, $path, $name]) {
            if ($path === null || $path === '') {
                continue;
            }

            $files[] = [
                'disk' => $disk,
                'path' => $path,
                'name' => $name !== null && $name !== '' ? $name : basename($path),
                'mime' => null,
                'label' => $label,
            ];
        }

        return $files;
    }

    private function makeAgreementNumber(Agreement $agreement): string
    {
        $year = $agreement->created_at !== null
            ? $agreement->created_at->format('Y')
            : now()->format('Y');

        return sprintf('AGR-%s-%04d', $year, $agreement->id);
    }

    private function recordApproval(
        Agreement $agreement,
        User $actor,
        string $action,
        ?string $comments = null,
        ?string $signature = null
    ): AgreementApproval {
        return $agreement->approvals()->create([
            'approver_id' => $actor->id,
            'role' => $actor->role,
            'action' => $action,
            'comments' => $comments !== null && trim($comments) !== '' ? trim($comments) : null,
            'signature' => $signature,
            'acted_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyFormData(Agreement $agreement, array $data): void
    {
        $agreement->fill([
            'manager_id' => $data['manager_id'] ?? $agreement->manager_id,
            'director_id' => $data['director_id'] ?? $agreement->director_id,
            'tenure_type' => $data['tenure_type'] ?? null,
            'tenure_start' => $data['tenure_start'] ?? null,
            'tenure_end' => $data['tenure_end'] ?? null,
            'termination_notice_days' => $data['termination_notice_days'] ?? null,
            'signature_mode' => $data['signature_mode'] ?? $agreement->signature_mode,
            'purpose' => $data['purpose'] ?? null,
            'first_party_name' => $agreement->first_party_name ?: $this->firstPartyName(),
            'first_party_office' => $data['first_party_office'] ?? null,
            'second_party' => $data['second_party'] ?? null,
            'vendor_name' => $data['vendor_name'] ?? null,
            'vendor_email' => $data['vendor_email'] ?? null,
        ]);

        $agreement->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyAttachmentChanges(Agreement $agreement, array $data, ?UploadedFile $attachment): void
    {
        $remove = filter_var($data['remove_attachment'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($remove && $agreement->attachment_path !== null) {
            $this->deleteDocument($agreement, 'attachment');
        }

        if ($attachment !== null) {
            $this->storeDocument($agreement, 'attachment', $attachment);
        }
    }

    private function storeDocument(Agreement $agreement, string $kind, UploadedFile $file): void
    {
        $disk = (string) config('agreement.disk', 'local');

        $pathColumn = match ($kind) {
            'legal' => 'legal_document_path',
            'signed' => 'signed_file_path',
            default => 'attachment_path',
        };
        $nameColumn = match ($kind) {
            'legal' => 'legal_document_name',
            'signed' => 'signed_file_name',
            default => 'attachment_name',
        };
        $sizeColumn = match ($kind) {
            'legal' => 'legal_document_size',
            'signed' => 'signed_file_size',
            default => 'attachment_size',
        };

        if ($agreement->{$pathColumn} !== null) {
            Storage::disk($disk)->delete($agreement->{$pathColumn});
        }

        $extension = $file->getClientOriginalExtension() ?: $file->extension();
        $stored = $file->storeAs(
            'agreements/'.$agreement->id,
            Str::uuid().($extension ? '.'.$extension : ''),
            $disk
        );

        $agreement->forceFill([
            $pathColumn => $stored,
            $nameColumn => $file->getClientOriginalName(),
            $sizeColumn => $file->getSize(),
        ])->save();
    }

    private function deleteDocument(Agreement $agreement, string $kind): void
    {
        $disk = (string) config('agreement.disk', 'local');

        $pathColumn = match ($kind) {
            'legal' => 'legal_document_path',
            'signed' => 'signed_file_path',
            default => 'attachment_path',
        };
        $nameColumn = match ($kind) {
            'legal' => 'legal_document_name',
            'signed' => 'signed_file_name',
            default => 'attachment_name',
        };
        $sizeColumn = match ($kind) {
            'legal' => 'legal_document_size',
            'signed' => 'signed_file_size',
            default => 'attachment_size',
        };

        if ($agreement->{$pathColumn} !== null) {
            Storage::disk($disk)->delete($agreement->{$pathColumn});
        }

        $agreement->forceFill([
            $pathColumn => null,
            $nameColumn => null,
            $sizeColumn => null,
        ])->save();
    }

    private function assertCanEdit(Agreement $agreement, User $actor): void
    {
        if (! $agreement->canBeEditedBy($actor)) {
            throw ValidationException::withMessages([
                'agreement' => 'Only the submitter can edit this agreement, and only while it is returned for editing.',
            ]);
        }
    }

    private function assertOpen(Agreement $agreement): void
    {
        if ($agreement->isFinal()) {
            throw ValidationException::withMessages([
                'agreement' => 'This agreement has already been closed.',
            ]);
        }
    }

    private function assertCanAct(Agreement $agreement, User $actor): void
    {
        if (! $agreement->canBeActedOnBy($actor)) {
            throw ValidationException::withMessages([
                'agreement' => 'This agreement is not waiting on your approval.',
            ]);
        }
    }

    private function freshAgreement(Agreement $agreement): Agreement
    {
        return $agreement->fresh(['employee', 'manager', 'director', 'approvals.approver']);
    }

    private function notifyCompleted(Agreement $agreement, ?User $actor = null, ?string $comments = null): void
    {
        try {
            $this->mail->sendCompleted($this->mailPayload($agreement), [
                'comments' => $comments,
                'approved_by' => $actor?->name,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function notifyStageApproved(Agreement $agreement, User $actor, ?string $comments): void
    {
        try {
            $this->mail->sendStageApproved($this->mailPayload($agreement), [
                'approved_by' => $actor->name,
                'approved_by_role' => $actor->role_label,
                'next_stage_label' => AgreementStatus::label($agreement->status) ?? $agreement->status,
                'comments' => $comments,
                'approved_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function notifyNextApprover(
        Agreement $agreement,
        ?string $comments = null,
        ?string $approvedBy = null,
        bool $resubmitted = false
    ): void
    {
        try {
            $approvers = $this->resolveNextApprovers($agreement);
            if ($approvers === []) {
                return;
            }

            $payload = $this->mailPayload($agreement);
            $stageLabel = AgreementStatus::label($agreement->status) ?? $agreement->status;
            $expiresAt = now()->addDays(7);

            foreach ($approvers as $approver) {
                if (! $approver->email) {
                    continue;
                }

                $approveUrl = URL::temporarySignedRoute('agreements.email-action.show', $expiresAt, [
                    'agreement' => $agreement->id,
                    'user' => $approver->id,
                    'action' => 'approve',
                ]);

                $rejectUrl = URL::temporarySignedRoute('agreements.email-action.show', $expiresAt, [
                    'agreement' => $agreement->id,
                    'user' => $approver->id,
                    'action' => 'reject',
                ]);

                $this->mail->sendPendingApproval(
                    $payload,
                    $approver->email,
                    $approver->name,
                    $stageLabel,
                    $approveUrl,
                    $rejectUrl,
                    $comments,
                    $approvedBy,
                    $resubmitted
                );
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @return array<int, User>
     */
    private function resolveNextApprovers(Agreement $agreement): array
    {
        $role = $agreement->nextActionRole();
        if ($role === null) {
            return [];
        }

        if ($role === UserRole::MANAGER) {
            $manager = $agreement->manager;

            return $manager && $manager->is_active ? [$manager] : [];
        }

        if ($role === UserRole::DIRECTOR) {
            $director = $agreement->director;

            return $director && $director->is_active ? [$director] : [];
        }

        return User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->get()
            ->all();
    }

    private function resolveRoleEmail(string $role, string $fallbackConfigKey): string
    {
        return (string) (User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('email') ?? config($fallbackConfigKey));
    }

    private function notifyRejected(Agreement $agreement, User $actor, string $comments): void
    {
        try {
            $this->mail->sendRejected($this->mailPayload($agreement), [
                'rejected_by' => $actor->name,
                'rejected_by_role' => $actor->role_label,
                'comments' => $comments,
                'rejected_at' => $agreement->rejected_at,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function notifyReturned(Agreement $agreement, User $actor, string $comments): void
    {
        try {
            $this->mail->sendReturnedForEdit($this->mailPayload($agreement), [
                'returned_by' => $actor->name,
                'returned_by_role' => $actor->role_label,
                'comments' => $comments,
                'returned_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
