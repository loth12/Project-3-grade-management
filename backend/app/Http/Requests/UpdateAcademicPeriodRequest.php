<?php

namespace App\Http\Requests;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicPeriodRequest extends FormRequest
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
        $academicPeriod = $this->route('academic_period');

        // Use submitted values or fall back to existing values.
        $academicYearId = $this->input(
            'academic_year_id',
            $academicPeriod->academic_year_id
        );

        $startDate = $this->input(
            'start_date',
            $academicPeriod->start_date
        );

        $endDate = $this->input(
            'end_date',
            $academicPeriod->end_date
        );

        // Retrieve the effective academic year.
        $academicYear = AcademicYear::find($academicYearId);

        $rules = [
            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('academic_periods', 'name')
                    ->where('academic_year_id', $academicYearId)
                    ->ignore($academicPeriod->id),
            ],

            'start_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'end_date' => [
                'sometimes',
                'required',
                'date',
            ],
        ];

        // Validate the effective date range against the academic year.
        if ($academicYear) {
            $rules['start_date'][] = 'after_or_equal:' . $academicYear->start_date;
            $rules['start_date'][] = 'before_or_equal:' . $academicYear->end_date;

            $rules['end_date'][] = 'after_or_equal:' . $academicYear->start_date;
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
                $academicPeriod = $this->route('academic_period');

                // Skip overlap validation if submitted fields have errors.
                if (
                    $validator->errors()->has('academic_year_id') ||
                    $validator->errors()->has('start_date') ||
                    $validator->errors()->has('end_date')
                ) {
                    return;
                }

                // Retrieve submitted values or existing values.
                $academicYearId = $this->input(
                    'academic_year_id',
                    $academicPeriod->academic_year_id
                );

                $newStart = $this->input(
                    'start_date',
                    $academicPeriod->start_date
                );

                $newEnd = $this->input(
                    'end_date',
                    $academicPeriod->end_date
                );

                // Ensure the end date is later than the start date.
                if (strtotime($newEnd) <= strtotime($newStart)) {
                    $validator->errors()->add(
                        'end_date',
                        'The end date must be later than the start date.'
                    );

                    return;
                }

                // Check for overlapping periods, excluding the current period.
                $overlap = AcademicPeriod::where('academic_year_id', $academicYearId)
                    ->where('id', '!=', $academicPeriod->id)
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
