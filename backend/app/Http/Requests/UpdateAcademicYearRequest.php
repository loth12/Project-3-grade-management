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
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get the academic year being updated.
        $academicYear = $this->route('academic_year');

        // Use submitted dates when provided, otherwise use existing dates.
        $startDate = $this->input('start_date', $academicYear->start_date);
        $endDate = $this->input('end_date', $academicYear->end_date);

        return [
            // Academic year name must be unique, excluding the current record.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('academic_years', 'name')->ignore($academicYear->id),
            ],

            // Start date must be earlier than the effective end date.
            'start_date' => [
                'sometimes',
                'required',
                'date',
                function ($attribute, $value, $fail) use ($endDate) {
                    if (strtotime($value) >= strtotime($endDate)) {
                        $fail('The start date must be earlier than the end date.');
                    }
                },
            ],

            // End date must be later than the effective start date.
            'end_date' => [
                'sometimes',
                'required',
                'date',
                function ($attribute, $value, $fail) use ($startDate) {
                    if (strtotime($value) <= strtotime($startDate)) {
                        $fail('The end date must be later than the start date.');
                    }
                },
            ],

            // Optional: must be a boolean when provided.
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
