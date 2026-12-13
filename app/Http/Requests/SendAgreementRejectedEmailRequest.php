<?php

namespace App\Http\Requests;

class SendAgreementRejectedEmailRequest extends SendAgreementCompletedEmailRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'rejected_by' => ['required', 'string', 'max:255'],
            'rejected_by_role' => ['nullable', 'string', 'max:100'],
            'comments' => ['required', 'string', 'max:2000'],
            'rejected_at' => ['nullable', 'date'],
        ]);
    }
}
