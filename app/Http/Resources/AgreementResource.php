<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;

class AgreementResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'agreement_no' => $this->agreement_no,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'tenure_type' => $this->tenure_type,
            'tenure_start' => optional($this->tenure_start)->toDateString(),
            'tenure_end' => optional($this->tenure_end)->toDateString(),
            'tenure_label' => $this->tenureLabel(),
            'termination_notice_days' => $this->termination_notice_days,
            'signature_mode' => $this->signature_mode,
            'signature_label' => $this->signature_label,
            'purpose' => $this->purpose,
            'first_party_name' => $this->first_party_name
                ?: (string) config('agreement.first_party.name', 'Misumi India Pvt Ltd'),
            'first_party_office' => $this->first_party_office,
            'first_party_office_label' => $this->firstPartyOfficeLabel(),
            'first_party_label' => $this->firstPartyLabel(),
            'second_party' => $this->second_party ?: $this->vendor_name,
            'vendor_name' => $this->vendor_name,
            'vendor_email' => $this->vendor_email,
            'legal_email' => $this->legal_email
                ?: User::query()->where('role', UserRole::LEGAL)->where('is_active', true)->value('email')
                ?? config('agreement.legal_email'),
            'md_email' => $this->md_email
                ?: User::query()->where('role', UserRole::MD)->where('is_active', true)->value('email')
                ?? config('agreement.md_email'),
            'attachment' => $this->attachmentPayload('attachment'),
            'legal_attachment' => $this->attachmentPayload('legal'),
            'signed_attachment' => $this->attachmentPayload('signed'),
            'employee' => $this->whenLoaded('employee', function () {
                return $this->employee ? new EmployeeResource($this->employee) : null;
            }),
            'manager' => $this->whenLoaded('manager', function () {
                return $this->manager ? new EmployeeResource($this->manager) : null;
            }),
            'director' => $this->whenLoaded('director', function () {
                return $this->director ? new EmployeeResource($this->director) : null;
            }),
            'approvals' => AgreementApprovalResource::collection($this->whenLoaded('approvals')),
            'submitted_at' => optional($this->submitted_at)->toJSON(),
            'completed_at' => optional($this->completed_at)->toJSON(),
            'rejected_at' => optional($this->rejected_at)->toJSON(),
            'created_at' => optional($this->created_at)->toJSON(),
            'can_act' => $viewer ? $this->canBeActedOnBy($viewer) : false,
            'can_edit' => $viewer ? $this->canBeEditedBy($viewer) : false,
            'next_action_role' => $this->nextActionRole(),
            'next_action_label' => $this->nextActionLabel(),
        ];
    }
}
