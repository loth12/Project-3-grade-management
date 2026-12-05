<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A guardian may optionally be linked to an existing user account.
            // The user account can only be associated with one guardian.
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('guardians', 'user_id'),
            ],

            // The guardian's first name is required.
            'first_name' => [
                'required',
                'string',
                'max:255',
            ],

            // The guardian's last name is required.
            'last_name' => [
                'required',
                'string',
                'max:255',
            ],

            // The phone number is stored as a string to preserve
            // leading zeros and international prefixes.
            'phone_number' => [
                'required',
                'string',
                'max:20',
            ],

            // Email and address are optional.
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'address' => [
                'nullable',
                'string',
            ],
        ];
    }
}
