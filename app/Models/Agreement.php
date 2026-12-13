<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\SignatureMode;
use App\Enums\TenureType;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agreement extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'agreement_no',
        'user_id',
        'manager_id',
        'director_id',
        'legal_email',
        'md_email',
        'tenure_type',
        'tenure_start',
        'tenure_end',
        'renewal_reminders_sent',
        'termination_notice_days',
        'signature_mode',
        'purpose',
        'first_party_name',
        'first_party_office',
        'second_party',
        'vendor_name',
        'vendor_email',
        'status',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'legal_document_path',
        'legal_document_name',
        'legal_document_size',
        'signed_file_path',
        'signed_file_name',
        'signed_file_size',
        'submitted_at',
        'completed_at',
        'rejected_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'tenure_start' => 'date',
        'tenure_end' => 'date',
        'renewal_reminders_sent' => 'array',
        'termination_notice_days' => 'integer',
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',
        'rejected_at' => 'datetime',
        'attachment_size' => 'integer',
        'legal_document_size' => 'integer',
        'signed_file_size' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function director(): BelongsTo
    {
        return $this->belongsTo(User::class, 'director_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AgreementApproval::class)->orderBy('acted_at')->orderBy('id');
    }

    public function getStatusLabelAttribute(): ?string
    {
        return AgreementStatus::label($this->status);
    }

    public function getSignatureLabelAttribute(): ?string
    {
        return SignatureMode::label($this->signature_mode);
    }

    /**
     * The human label of the signing office ("Pune" …), falling back to the raw
     * stored value when it is no longer listed in the config.
     */
    public function firstPartyOfficeLabel(): ?string
    {
        if ($this->first_party_office === null) {
            return null;
        }

        $offices = (array) config('agreement.first_party.offices', []);

        return $offices[$this->first_party_office] ?? $this->first_party_office;
    }

    /**
     * "Misumi India Pvt Ltd · Pune" — what the detail page and the emails show.
     */
    public function firstPartyLabel(): string
    {
        $name = $this->first_party_name ?: (string) config('agreement.first_party.name', 'Misumi India Pvt Ltd');
        $office = $this->firstPartyOfficeLabel();

        return $office === null ? $name : $name.' · '.$office;
    }

    public function isPending(): bool
    {
        return AgreementStatus::isPending($this->status);
    }

    public function isFinal(): bool
    {
        return AgreementStatus::isFinal($this->status);
    }

    public function isVirtualSignature(): bool
    {
        return $this->signature_mode === SignatureMode::VIRTUAL;
    }

    /**
     * "Yearly" when the request used the legacy tenure type, otherwise the
     * formatted date range used by the newer form.
     */
    public function tenureLabel(): string
    {
        if ($this->tenure_type !== null) {
            return TenureType::label($this->tenure_type) ?? '—';
        }

        if ($this->tenure_start === null && $this->tenure_end === null) {
            return '—';
        }

        $start = $this->tenure_start ? $this->tenure_start->format('d M Y') : '—';
        $end = $this->tenure_end ? $this->tenure_end->format('d M Y') : '—';

        return sprintf('%s – %s', $start, $end);
    }

    /**
     * Label used in the subject line: "Yearly", "Quarterly", ...
     * Date-only agreements are classified by their duration.
     */
    public function contractTypeLabel(): string
    {
        if ($this->tenure_type !== null) {
            $label = TenureType::label($this->tenure_type);

            if ($label !== null) {
                return $label;
            }
        }

        if ($this->tenure_start === null || $this->tenure_end === null) {
            return 'Contract';
        }

        $months = $this->tenure_start->diffInMonths($this->tenure_end);

        if ($months <= 1) {
            return TenureType::label(TenureType::MONTHLY);
        }

        if ($months <= 3) {
            return TenureType::label(TenureType::QUARTERLY);
        }

        if ($months <= 12) {
            return TenureType::label(TenureType::YEARLY);
        }

        return 'Multi-year';
    }

    public function nextActionRole(): ?string
    {
        return AgreementStatus::approverRole($this->status);
    }

    public function nextActionLabel(): ?string
    {
        return UserRole::label($this->nextActionRole());
    }

    /**
     * Mirrors AgreementPolicy@act. The workflow service uses the same rules.
     */
    public function canBeActedOnBy(User $user): bool
    {
        $role = $this->nextActionRole();

        if ($role === null || $user->role !== $role) {
            return false;
        }

        if ($role === UserRole::MANAGER) {
            return (int) $this->manager_id === (int) $user->id;
        }

        if ($role === UserRole::DIRECTOR) {
            return (int) $this->director_id === (int) $user->id;
        }

        return in_array($role, [UserRole::LEGAL, UserRole::MD], true);
    }

    public function canBeEditedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id
            && in_array($this->status, [AgreementStatus::RETURNED_FOR_EDIT, AgreementStatus::SAVED_DRAFT], true);
    }

    /**
     * File metadata consumed by the frontend attachment cards.
     *
     * @return array<string, mixed>|null
     */
    public function attachmentPayload(string $kind = 'attachment'): ?array
    {
        $map = [
            'attachment' => ['attachment_name', 'attachment_size'],
            'legal' => ['legal_document_name', 'legal_document_size'],
            'signed' => ['signed_file_name', 'signed_file_size'],
        ];

        [$nameColumn, $sizeColumn] = $map[$kind] ?? $map['attachment'];

        if ($this->{$nameColumn} === null) {
            return null;
        }

        return [
            'name' => $this->{$nameColumn},
            'size' => (int) ($this->{$sizeColumn} ?? 0),
            'available' => $this->filePathFor($kind) !== null,
        ];
    }

    public function filePathFor(string $kind): ?string
    {
        $path = match ($kind) {
            'legal' => $this->legal_document_path,
            'signed' => $this->signed_file_path,
            default => $this->attachment_path,
        };

        return $path !== null && $path !== '' ? $path : null;
    }

    public function fileNameFor(string $kind): string
    {
        $name = match ($kind) {
            'legal' => $this->legal_document_name,
            'signed' => $this->signed_file_name,
            default => $this->attachment_name,
        };

        return $name ?: sprintf('%s-%s', $this->agreement_no, $kind);
    }

    /**
     * Transfer agreement ownership to a new user.
     *
     * @param  int  $newUserId
     * @return bool
     */
    public function transferOwnership(int $newUserId): bool
    {
        $newUser = User::find($newUserId);

        if ($newUser === null || ! $newUser->is_active) {
            return false;
        }

        $this->user_id = $newUserId;
        $this->save();

        return true;
    }
}
