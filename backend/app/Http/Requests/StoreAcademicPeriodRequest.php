<?php

namespace App\Http\Requests;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicPeriodRequest extends FormRequest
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
     */
    public function rules(): array
    {
        // Retrieve the selected academic year.
        $academicYear = AcademicYear::find(
            $this->input('academic_year_id')
        );

        $rules = [
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Period names must be unique within the same academic year.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('academic_periods', 'name')
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
            ],
        ];

        // Ensure the period falls within the academic year's boundaries.
        if ($academicYear) {
            $rules['start_date'][] = 'after_or_equal:' . $academicYear->start_date;
            $rules['start_date'][] = 'before_or_equal:' . $academicYear->end_date;
            $rules['end_date'][] = 'before_or_equal:' . $academicYear->end_date;
        }

        return $rules;
    }

    /**
     * Perform additional validation after the normal validation rules.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                // Skip overlap validation if essential fields have errors.
                if (
                    $validator->errors()->has('academic_year_id') ||
                    $validator->errors()->has('start_date') ||
                    $validator->errors()->has('end_date')
                ) {
                    return;
                }

                $academicYearId = $this->input('academic_year_id');
                $newStart = $this->input('start_date');
                $newEnd = $this->input('end_date');

                // Check for overlapping periods within the same academic year.
                $overlap = AcademicPeriod::where('academic_year_id', $academicYearId)
                    ->where('start_date', '<=', $newEnd)
                    ->where('end_date', '>=', $newStart)
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add(
                        'start_date',
                        'This academic period overlaps with an existing period.'
                    );
                }
            },
        ];
    }
}
