<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Carbon\Carbon;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        $enrollment = $this->route('enrollment');

        $academicYearId = $this->input(
            'academic_year_id',
            $enrollment->academic_year_id
        );

        $academicYearChanged = $this->exists('academic_year_id')
            && (string) $academicYearId !== (string) $enrollment->academic_year_id;

        $status = $this->input('status', $enrollment->status);

        $endedAt = $this->input(
            'ended_at',
            $enrollment->ended_at?->toDateString()
        );

        $endedAtRules = [
            'nullable',
            'date',
            'after_or_equal:enrollment_date',
        ];

        if ($status === 'ACTIVE') {
            $endedAtRules[] = Rule::prohibitedIf(true);

            // When reactivating an enrollment, ended_at must be
            // explicitly provided as null.
            if ($enrollment->status !== 'ACTIVE') {
                $endedAtRules[] = 'present';
            }
        } else {
            $endedAtRules[] = Rule::requiredIf(
                fn () => $endedAt === null
            );
        }

        return [
            'student_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:students,id',
            ],

            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            'class_id' => [
                Rule::requiredIf($academicYearChanged),
                'integer',
                Rule::exists('classes', 'id')
                    ->where('academic_year_id', $academicYearId),
            ],

            'student_matricule' => [
                Rule::requiredIf($academicYearChanged),
                'string',
                'max:50',
                Rule::unique('enrollments', 'student_matricule')
                    ->where('academic_year_id', $academicYearId)
                    ->ignore($enrollment),
            ],

            'enrollment_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'ended_at' => $endedAtRules,

            'enrollment_type' => [
                'sometimes',
                'required',
                'string',
                'in:NEW,RE_ENROLLMENT',
            ],

            'status' => [
                'sometimes',
                'required',
                'string',
                'in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN',
            ],
        ];
    }

    /**
     * Validate the effective enrollment dates together.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $enrollment = $this->route('enrollment');

                $enrollmentDate = $this->input(
                    'enrollment_date',
                    $enrollment->enrollment_date->toDateString()
                );

                $endedAt = $this->input(
                    'ended_at',
                    $enrollment->ended_at?->toDateString()
                );

                if (
                    $endedAt !== null
                    && Carbon::parse($endedAt)->lt(Carbon::parse($enrollmentDate))
                ) {
                    $validator->errors()->add(
                        'ended_at',
                        'The end date must be on or after the enrollment date.'
                    );
                }
            },
        ];
    }
}
