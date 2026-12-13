<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementApproval extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'agreement_id',
        'approver_id',
        'role',
        'action',
        'comments',
        'signature',
        'acted_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'acted_at' => 'datetime',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function getRoleLabelAttribute(): ?string
    {
        return UserRole::label($this->role);
    }

    public function getActionLabelAttribute(): ?string
    {
        return ApprovalAction::label($this->action);
    }
}
