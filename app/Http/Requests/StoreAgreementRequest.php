<?php

namespace App\Http\Requests;

use App\Enums\SignatureMode;
use App\Enums\TenureType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreAgreementRequest extends FormRequest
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
        $maxKb = (int) config('agreement.attachment.max_kb', 10240);
        $mimes = implode(',', (array) config('agreement.attachment.mimes', ['pdf', 'docx']));
        $notice = implode(',', (array) config('agreement.termination_notice_days', [15, 30, 45, 60, 75, 90]));
        $offices = implode(',', array_keys((array) config('agreement.first_party.offices', [])));

        return [
            'manager_id' => ['required', 'integer', 'exists:users,id'],
            'director_id' => ['required', 'integer', 'exists:users,id'],
            'tenure_type' => ['nullable', 'string', 'in:'.implode(',', TenureType::all())],
            'tenure_start' => ['nullable', 'date'],
            'tenure_end' => ['nullable', 'date'],
            'termination_notice_days' => ['required', 'integer', 'in:'.$notice],
            'signature_mode' => ['required', 'string', 'in:'.implode(',', SignatureMode::all())],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'first_party_office' => ['nullable', 'string', 'in:'.$offices],
            'second_party' => ['nullable', 'string', 'max:255'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'vendor_email' => ['nullable', 'email', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
            'remove_attachment' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachment.mimes' => 'Only PDF and DOCX files are allowed.',
            'attachment.max' => 'The attachment may not be larger than the configured upload limit.',
            'first_party_office.in' => 'Please choose one of the Misumi India offices for the first party.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $actor = $this->user();
            $manager = User::find($this->input('manager_id'));
            $director = User::find($this->input('director_id'));

            if ($manager === null || $manager->role !== UserRole::MANAGER || ! $manager->is_active) {
                $validator->errors()->add('manager_id', 'Please select an active manager.');
            }

            if ($director === null || $director->role !== UserRole::DIRECTOR || ! $director->is_active) {
                $validator->errors()->add('director_id', 'Please select an active director.');
            } elseif ($actor !== null && (int) $director->id === (int) $actor->id) {
                $validator->errors()->add('director_id', 'You cannot select yourself as the approving director.');
            } elseif ($manager !== null && (int) $director->id === (int) $manager->id) {
                $validator->errors()->add('director_id', 'The director must be different from the manager.');
            }

            if ($manager !== null && $actor !== null
                && (int) $manager->id === (int) $actor->id
                && $actor->role !== UserRole::MANAGER) {
                $validator->errors()->add('manager_id', 'You cannot select yourself as the approving manager.');
            }

            $hasType = $this->filled('tenure_type');
            $hasStart = $this->filled('tenure_start');
            $hasEnd = $this->filled('tenure_end');

            if (! $hasType && ! ($hasStart && $hasEnd)) {
                $validator->errors()->add(
                    'tenure_type',
                    'Choose an agreement tenure type or a start and end date.'
                );
            }

            if ($hasStart xor $hasEnd) {
                $validator->errors()->add('tenure_end', 'Provide both the agreement start and end dates.');
            }

            if ($hasStart && $hasEnd && strtotime((string) $this->input('tenure_end')) < strtotime((string) $this->input('tenure_start'))) {
                $validator->errors()->add('tenure_end', 'The agreement end date must be on or after the start date.');
            }
        });
    }
}
