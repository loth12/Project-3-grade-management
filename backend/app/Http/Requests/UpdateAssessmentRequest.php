<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user is authorized
     * to update the specified assessment.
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
     * - Only submitted attributes are required during partial updates.
     * - Referenced records exist in their respective tables.
     * - Composite relationships remain consistent after an update.
     * - Numerical values respect the database constraints.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the assessment being updated through route model binding.
        $assessment = $this->route('assessment');

        // Determine the effective values: submitted values take precedence
        // over existing database values when a field is omitted.
        $classSubjectId = $this->input(
            'class_subject_id',
            $assessment->class_subject_id
        );

        $classId = $this->input(
            'class_id',
            $assessment->class_id
        );

        $academicYearId = $this->input(
            'academic_year_id',
            $assessment->academic_year_id
        );

        $academicPeriodId = $this->input(
            'academic_period_id',
            $assessment->academic_period_id
        );

        return [
            /*
            |--------------------------------------------------------------------------
            | Assessment Information
            |--------------------------------------------------------------------------
            */

            // Assessment title or name.
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Class and Academic Context
            |--------------------------------------------------------------------------
            */

            // Ensure the class-subject association belongs to the effective class.
            'class_subject_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('class_subjects', 'id')
                    ->where('class_id', $classId),
            ],

            // Ensure the effective class belongs to the effective academic year.
            'class_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('classes', 'id')
                    ->where('academic_year_id', $academicYearId),
            ],

            // Ensure the academic year exists.
            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Ensure the academic period belongs to the effective academic year.
            'academic_period_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('academic_periods', 'id')
                    ->where('academic_year_id', $academicYearId),
            ],

            /*
            |--------------------------------------------------------------------------
            | Assessment Configuration
            |--------------------------------------------------------------------------
            */

            // Ensure the selected grading scale exists.
            'grading_scale_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:grading_scales,id',
            ],

            // Ensure the selected assessment type exists.
            'assessment_type_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:assessment_types,id',
            ],

            // Optional additional information about the assessment.
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Assessment Schedule and Scoring
            |--------------------------------------------------------------------------
            */

            // Date on which the assessment is scheduled.
            'assessment_date' => [
                'sometimes',
                'required',
                'date',
            ],

            // Maximum score must be positive and fit decimal(5,2).
            'max_score' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],

            // Relative assessment weighting factor must be positive.
            'weight' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],
        ];
    }
}
