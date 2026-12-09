<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\AcademicYear;
use App\Models\AcademicPeriod;

class UpdateAcademicPeriodRequest extends FormRequest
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
        // Retrieve the academic year selected in the request.
        $academicYear = AcademicYear::find($this->input('academic_year_id'));

        // Retrieve the academic period being updated.
        $academicPeriod = $this->route('academic_period');

        // Define the validation rules.
        $rules = [
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Period names must be unique within the same academic year,
            // excluding the current period being updated.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('academic_periods', 'name')
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->ignore($academicPeriod->id),
            ],

            'start_date' => ['required', 'date'],

            // The end date must be after the start date.
            'end_date' => ['required', 'date', 'after:start_date'],
        ];

        // Ensure both dates fall within the selected academic year.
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
                    $validator->errors()->has('name') ||
                    $validator->errors()->has('start_date') ||
                    $validator->errors()->has('end_date')
                ) {
                    return;
                }

                // Retrieve the academic period being updated.
                $academicPeriod = $this->route('academic_period');

                // Retrieve the submitted values.
                $academicYearId = $this->input('academic_year_id');
                $newStart = $this->input('start_date');
                $newEnd = $this->input('end_date');

                // Check for overlapping periods in the same academic year,
                // excluding the current period.
                $overlap = AcademicPeriod::where('academic_year_id', $academicYearId)
                    ->where('id', '!=', $academicPeriod->id)
                    ->where('start_date', '<=', $newEnd)
                    ->where('end_date', '>=', $newStart)
                    ->exists();

                // Add a validation error if an overlap is found.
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
