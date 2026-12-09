<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEducationProgramRequest extends FormRequest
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
        // Retrieve the current education program from the route.
        // This allows its existing code to be excluded from uniqueness validation.
        $educationProgram = $this->route('education_program');

        return [
            // The name is optional, but must be valid if provided.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // The code is optional, but must remain unique among other education programs.
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('education_programs', 'code')->ignore($educationProgram),
            ],

            // The description is optional and can explicitly be set to null.
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            // The active status is optional, but must be a strict boolean if provided.
            'is_active' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],
        ];
    }
}
