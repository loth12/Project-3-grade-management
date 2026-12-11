<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user is authorized
     * to create a new assessment.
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
     * - All required assessment attributes are provided.
     * - Referenced records exist in their respective tables.
     * - Related records belong to the same class and academic year.
     * - Numerical values respect the database constraints.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Assessment Information
            |--------------------------------------------------------------------------
            */

            // Assessment title or name.
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Class and Academic Context
            |--------------------------------------------------------------------------
            */

            // Ensure the class-subject association belongs to the selected class.
            'class_subject_id' => [
                'required',
                'integer',
                Rule::exists('class_subjects', 'id')
                    ->where('class_id', $this->input('class_id')),
            ],

            // Ensure the selected class belongs to the specified academic year.
            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],

            // Ensure the academic year exists.
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Ensure the academic period belongs to the selected academic year.
            'academic_period_id' => [
                'required',
                'integer',
                Rule::exists('academic_periods', 'id')
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],

            /*
            |--------------------------------------------------------------------------
            | Assessment Configuration
            |--------------------------------------------------------------------------
            */

            // Ensure the selected grading scale exists.
            'grading_scale_id' => [
                'required',
                'integer',
                'exists:grading_scales,id',
            ],

            // Ensure the selected assessment type exists.
            'assessment_type_id' => [
                'required',
                'integer',
                'exists:assessment_types,id',
            ],

            // Optional additional information about the assessment.
            'description' => [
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
                'required',
                'date',
            ],

            // Maximum score obtainable; must be positive and fit decimal(5,2).
            'max_score' => [
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],

            // Relative assessment weighting factor; must be positive.
            'weight' => [
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],
        ];
    }
}
