<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AgreementApprovalResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'role_label' => $this->role_label,
            'action' => $this->action,
            'action_label' => $this->action_label,
            'comments' => $this->comments,
            'signature' => $this->signature,
            'acted_at' => optional($this->acted_at)->toJSON(),
            'approver' => $this->whenLoaded('approver', function () {
                return $this->approver ? new UserResource($this->approver) : null;
            }),
        ];
    }
}
