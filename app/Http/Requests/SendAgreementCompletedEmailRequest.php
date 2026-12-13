<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendAgreementCompletedEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'agreement_no' => ['required', 'string', 'max:100'],
            'user_name' => ['required', 'string', 'max:255'],
            'user_email' => ['required', 'email', 'max:255'],
            'created_by' => ['nullable', 'string', 'max:255'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'vendor_email' => ['nullable', 'email', 'max:255'],
            'effective_from' => ['nullable', 'date'],
            'contract_tenure' => ['nullable', 'string', 'max:100'],
            'tenure_type' => ['nullable', 'in:monthly,quarterly,yearly,one_time'],
            'date_created' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
