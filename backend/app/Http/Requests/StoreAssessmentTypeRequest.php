<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssessmentTypeRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user is authorized
     * to create a new assessment type.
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
     * - The assessment type name is provided and unique.
     * - The optional description is a valid string.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Assessment Type Information
            |--------------------------------------------------------------------------
            */

            // Assessment type name must be unique across all assessment types.
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:assessment_types,name',
            ],

            // Optional additional information about the assessment type.
            'description' => [
                'nullable',
                'string',
            ],
        ];
    }
}
