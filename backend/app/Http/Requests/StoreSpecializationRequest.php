<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpecializationRequest extends FormRequest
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
        // Retrieve the education program ID supplied by the client.
        $educationProgramId = $this->input('education_program_id');

        return [
            // The specialization must belong to an existing education program.
            'education_program_id' => [
                'required',
                'integer',
                'exists:education_programs,id',
            ],

            // The specialization must have a name.
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            // The code must be unique within its education program.
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('specializations', 'code')
                    ->where('education_program_id', $educationProgramId),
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

            // The display order is optional and must be a non-negative integer.
            'display_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}
