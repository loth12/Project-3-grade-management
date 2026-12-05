<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpecializationRequest extends FormRequest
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
     */
    public function rules(): array
    {
        // Retrieve the specialization being updated from the route.
        // The resource route parameter is singular: {specialization}.
        $specialization = $this->route('specialization');

        // Use the submitted education program ID when provided.
        // Otherwise, keep the specialization's current education program ID.
        // This ensures the composite uniqueness check also works with partial updates.
        $educationProgramId = $this->input(
            'education_program_id',
            $specialization->education_program_id
        );

        return [
            // If provided, the education program must exist.
            'education_program_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:education_programs,id',
            ],

            // If provided, the specialization must have a valid name.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // The code must be unique within the selected education program.
            // Ignore the current specialization so it can retain its existing code.
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('specializations', 'code')
                    ->where('education_program_id', $educationProgramId)
                    ->ignore($specialization),
            ],

            // The description is optional and can explicitly be set to null.
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            // If provided, the active status must be a strict boolean (true or false).
            'is_active' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],

            // If provided, the display order must be a non-negative integer.
            'display_order' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],
        ];
    }
}
