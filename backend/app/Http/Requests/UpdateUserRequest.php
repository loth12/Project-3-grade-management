<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $targetUser = $this->route('user');

        return $actor !== null
            && $targetUser !== null
            && (
                $actor->role === 'ADMIN'
                || $actor->id === $targetUser->id
            );
    }

    public function rules(): array
    {
        $targetUser = $this->route('user');
        $isAdmin = $this->user()->role === 'ADMIN';

        $rules = [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($targetUser->id),
            ],
            'password' => [
                'sometimes',
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];

        if (!$isAdmin) {
            $rules['role'] = ['prohibited'];
            $rules['profile_id'] = ['prohibited'];
            $rules['account_status'] = ['prohibited'];
            $rules['is_active'] = ['prohibited'];

            return $rules;
        }

        $rules['account_status'] = [
            'sometimes',
            'required',
            Rule::in(['PENDING', 'APPROVED', 'REJECTED']),
        ];

        $rules['is_active'] = [
            'sometimes',
            'required',
            'boolean',
        ];

        $rules['role'] = [
            'required_if:account_status,APPROVED',
            'prohibited_unless:account_status,APPROVED',
            Rule::in(['ADMIN', 'TEACHER', 'STUDENT', 'GUARDIAN']),
        ];

        $role = $this->input('role');

        $profileTable = match ($role) {
            'TEACHER' => 'teachers',
            'STUDENT' => 'students',
            'GUARDIAN' => 'guardians',
            default => null,
        };

        $rules['profile_id'] = $role === 'ADMIN'
            ? ['prohibited']
            : [
                'required_if:account_status,APPROVED',
                'prohibited_unless:account_status,APPROVED',
                'integer',
                Rule::exists($profileTable ?? 'students', 'id'),
            ];

        return $rules;
    }
}
