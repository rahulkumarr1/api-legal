<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadSignedFileRequest extends FormRequest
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
        $maxKb = (int) config('agreement.signed_file.max_kb', 10240);
        $mimes = implode(',', (array) config('agreement.signed_file.mimes', ['pdf', 'docx', 'jpg', 'jpeg', 'png']));

        return [
            'signed_file' => ['required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signed_file.mimes' => 'Only PDF, DOCX, JPG, JPEG or PNG files are allowed.',
            'signed_file.max' => 'The signed file is larger than the configured upload limit.',
        ];
    }
}
