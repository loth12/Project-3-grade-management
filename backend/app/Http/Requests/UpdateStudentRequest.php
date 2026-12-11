<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            // Account linking is handled exclusively by UserService.
            'user_id' => ['prohibited'],

            'first_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'last_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'date_of_birth' => [
                'sometimes',
                'required',
                'date',
                'before:today',
            ],

            'gender' => [
                'sometimes',
                'required',
                'in:Male,Female',
            ],

            'place_of_birth' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'address' => [
                'sometimes',
                'required',
                'string',
            ],

            'phone_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],
        ];
    }
}
