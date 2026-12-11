<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentTypeRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user is authorized
     * to update the specified assessment type.
     *
     * Authorization policies and permissions can be implemented
     * here or handled separately.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules applied to the incoming request.
     *
     * The rules ensure that:
     * - Only submitted attributes are required.
     * - The assessment type name remains unique, excluding its own record.
     * - The optional description is a valid string when provided.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the assessment type being updated through route model binding.
        $assessmentType = $this->route('assessment_type');

        return [
            /*
            |--------------------------------------------------------------------------
            | Assessment Type Information
            |--------------------------------------------------------------------------
            */

            // Validate the name only when submitted.
            // Ignore the current record when checking for duplicate names.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('assessment_types', 'name')
                    ->ignore($assessmentType),
            ],

            // Allow the description to be updated or cleared.
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}
