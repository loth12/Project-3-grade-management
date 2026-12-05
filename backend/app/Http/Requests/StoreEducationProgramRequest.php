<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEducationProgramRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow the request. Authorization policies can be implemented later.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The education program must have a name.
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            // The program code must be unique across all education programs.
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('education_programs', 'code'),
            ],

            // The description is optional and can be null.
            'description' => [
                'nullable',
                'string',
            ],

            // The active status is optional and accepts only true or false.
            'is_active' => [
                'sometimes',
                'boolean:strict',
            ],
        ];
    }
}
