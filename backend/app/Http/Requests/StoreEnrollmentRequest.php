<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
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
        // Use the database default when the enrollment status is not provided.
        $status = $this->input('status', 'ACTIVE');

        return [
            // The enrollment must reference an existing student.
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
            ],

            // The enrollment must reference an existing academic year.
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // The selected class must belong to the selected academic year.
            // This mirrors the composite foreign key defined in the migration.
            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],

            // The matricule must be unique within the selected academic year.
            'student_matricule' => [
                'required',
                'string',
                'max:50',
                Rule::unique('enrollments', 'student_matricule')
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],

            // Every enrollment must have a valid enrollment date.
            'enrollment_date' => [
                'required',
                'date',
            ],

            // The end date depends on the enrollment status:
            // - ACTIVE: the end date must be absent or empty.
            // - Other statuses: the end date is required.
            // - When provided, it cannot precede the enrollment date.
            'ended_at' => [
                Rule::requiredIf(
                    fn () => in_array(
                        $status,
                        ['TRANSFERRED', 'COMPLETED', 'WITHDRAWN'],
                        true
                    )
                ),

                Rule::prohibitedIf(
                    fn () => $status === 'ACTIVE'
                ),

                'nullable',
                'date',
                'after_or_equal:enrollment_date',
            ],

            // The enrollment type must be NEW or RE_ENROLLMENT.
            // If omitted, the database default is NEW.
            'enrollment_type' => [
                'sometimes',
                'required',
                'string',
                'in:NEW,RE_ENROLLMENT',
            ],

            // The enrollment status must be one of the allowed values.
            // If omitted, the database default is ACTIVE.
            'status' => [
                'sometimes',
                'required',
                'string',
                'in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN',
            ],
        ];
    }
}
