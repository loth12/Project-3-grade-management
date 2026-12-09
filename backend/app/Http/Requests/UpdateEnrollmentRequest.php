<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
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
        // Retrieve the enrollment being updated from the route.
        // This assumes implicit route model binding is configured.
        $enrollment = $this->route('enrollment');

        // Determine whether the academic year is being changed.
        $academicYearChanged = $this->has('academic_year_id')
            && (string) $this->input('academic_year_id')
                !== (string) $enrollment->academic_year_id;

        // Use submitted values when available; otherwise, retain existing values.
        $academicYearId = $this->input(
            'academic_year_id',
            $enrollment->academic_year_id
        );

        $studentMatricule = $this->input(
            'student_matricule',
            $enrollment->student_matricule
        );

        $status = $this->input(
            'status',
            $enrollment->status
        );

        // The model casts enrollment_date to a date object.
        // Convert the existing value to a string for date validation.
        $enrollmentDate = $this->input(
            'enrollment_date',
            $enrollment->enrollment_date->toDateString()
        );

        // Determine the effective end date.
        // An explicitly submitted null must not fall back to the existing value.
        $endedAt = $this->input('ended_at', $enrollment->ended_at);

        // Prepare the end-date validation rules according to the effective status.
        $endedAtRules = [
            'nullable',
            'date',
            'after_or_equal:' . $enrollmentDate,
        ];

        if ($status === 'ACTIVE') {
            // Active enrollments cannot have an end date.
            $endedAtRules[] = Rule::prohibitedIf(true);

            // When changing a completed or otherwise ended enrollment
            // back to ACTIVE, explicitly require ended_at to be supplied as null.
            if ($enrollment->status !== 'ACTIVE') {
                $endedAtRules[] = 'present';
            }
        } else {
            // Non-active enrollments must have an end date.
            // Require it if neither the request nor the existing record provides one.
            $endedAtRules[] = Rule::requiredIf(
                fn () => $endedAt === null
            );
        }

        return [
            // If provided, the student must reference an existing record.
            'student_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:students,id',
            ],

            // If provided, the academic year must reference an existing record.
            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // The class must belong to the effective academic year.
            // A new class is required when the academic year changes.
            'class_id' => [
                Rule::requiredIf($academicYearChanged),
                'integer',
                Rule::exists('classes', 'id')
                    ->where('academic_year_id', $academicYearId),
            ],

            // The matricule must be unique within the effective academic year.
            // Ignore the current enrollment to allow it to retain its matricule.
            // Require it again if the academic year changes so uniqueness
            // can be checked against the new academic year.
            'student_matricule' => [
                Rule::requiredIf($academicYearChanged),
                'string',
                'max:50',
                Rule::unique('enrollments', 'student_matricule')
                    ->where('academic_year_id', $academicYearId)
                    ->ignore($enrollment),
            ],

            // If provided, the enrollment date must be valid.
            'enrollment_date' => [
                'sometimes',
                'required',
                'date',
            ],

            // Validate the end date according to the effective enrollment status.
            'ended_at' => $endedAtRules,

            // If provided, the enrollment type must be one of the allowed values.
            'enrollment_type' => [
                'sometimes',
                'required',
                'string',
                'in:NEW,RE_ENROLLMENT',
            ],

            // If provided, the enrollment status must be one of the allowed values.
            'status' => [
                'sometimes',
                'required',
                'string',
                'in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN',
            ],
        ];
    }
}
