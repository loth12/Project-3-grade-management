<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\AcademicYear;
use App\Models\AcademicPeriod;

class StoreAcademicPeriodRequest extends FormRequest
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
     */
    public function rules(): array
    {
        // Retrieve the academic year selected by the user.
        // This can return null if the submitted ID doesn't exist.
        $academicYear = AcademicYear::find($this->input('academic_year_id'));

        // Define the basic validation rules.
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

            'start_date' => ['required', 'date'],

            // The period must end after it starts.
            'end_date' => ['required', 'date', 'after:start_date'],
        ];

        // Apply academic-year date boundaries only if the academic year exists.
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

                // Skip overlap validation if essential fields have validation errors.
                if (
                    $validator->errors()->has('academic_year_id') ||
                    $validator->errors()->has('start_date') ||
                    $validator->errors()->has('end_date')
                ) {
                    return;
                }

                // Retrieve the submitted academic year and period dates.
                $academicYearId = $this->input('academic_year_id');
                $newStart = $this->input('start_date');
                $newEnd = $this->input('end_date');

                // Check whether another period in the same academic year
                // overlaps with the proposed date range.
                $overlap = AcademicPeriod::where('academic_year_id', $academicYearId)
                    ->where('start_date', '<=', $newEnd)
                    ->where('end_date', '>=', $newStart)
                    ->exists();

                // Reject the request if an overlapping period is found.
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
