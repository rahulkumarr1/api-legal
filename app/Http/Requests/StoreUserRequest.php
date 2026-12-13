<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:users,employee_code'],
            'department' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:'.implode(',', UserRole::all())],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $managerId = $this->input('manager_id');

            if ($managerId === null || $managerId === '') {
                return;
            }

            $manager = User::find($managerId);

            if ($manager === null || $manager->role !== UserRole::MANAGER || ! $manager->is_active) {
                $validator->errors()->add('manager_id', 'Please choose an active manager.');
            }
        });
    }
}
