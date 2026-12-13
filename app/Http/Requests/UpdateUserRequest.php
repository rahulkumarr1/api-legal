<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($target?->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'employee_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'employee_code')->ignore($target?->id),
            ],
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
            /** @var User|null $target */
            $target = $this->route('user');
            $actor = $this->user();
            $managerId = $this->input('manager_id');

            if ($managerId !== null && $managerId !== '') {
                $manager = User::find($managerId);

                if ($manager === null || $manager->role !== UserRole::MANAGER || ! $manager->is_active) {
                    $validator->errors()->add('manager_id', 'Please choose an active manager.');
                }

                if ($target !== null && (int) $managerId === (int) $target->id) {
                    $validator->errors()->add('manager_id', 'A user cannot be their own manager.');
                }
            }

            if ($target !== null && $actor !== null && (int) $target->id === (int) $actor->id) {
                if ($this->input('role') !== $actor->role) {
                    $validator->errors()->add('role', 'You cannot change your own role.');
                }

                if (! $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
                }
            }
        });
    }
}
