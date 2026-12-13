<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadLegalDocumentRequest extends FormRequest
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

        return [
            'legal_document' => ['required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal_document.mimes' => 'Only PDF and DOCX files are allowed.',
            'legal_document.max' => 'The document is larger than the configured upload limit.',
        ];
    }
}
