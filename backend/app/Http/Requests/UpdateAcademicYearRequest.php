<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicYearRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get the ID of the academic year being updated.
        $academicYearId = $this->route('academic_year')->id;

        return [
            // Academic year name must be unique, excluding the current record.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('academic_years', 'name')->ignore($academicYearId),
            ],

            // Both dates are required.
            'start_date' => [
                'required',
                'date',
            ],

            // End date must be later than the start date.
            'end_date' => [
                'required',
                'date',
                'after:start_date',
            ],

            // Optional: must be a boolean when provided.
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
