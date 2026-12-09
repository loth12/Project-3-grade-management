<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends FormRequest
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
     * Only the fields provided in the request will be validated.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Retrieve the guardian being updated from the route.
        $guardian = $this->route('guardian');

        return [
            // A guardian may optionally be linked to an existing user account.
            // The user account must remain unique across guardians,
            // excluding the guardian currently being updated.
            'user_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('guardians', 'user_id')->ignore($guardian),
            ],

            // Update the first name only when provided.
            'first_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // Update the last name only when provided.
            'last_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // Preserve the phone number as a string.
            'phone_number' => [
                'sometimes',
                'required',
                'string',
                'max:20',
            ],

            // Email can be updated, cleared, or left unchanged.
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
            ],

            // Address can be updated, cleared, or left unchanged.
            'address' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}

