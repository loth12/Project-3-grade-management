<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateStudentGuardianRequest extends FormRequest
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
        return [
            'student_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:students,id',
            ],

            'guardian_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:guardians,id',
            ],

            'relationship' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    'FATHER',
                    'MOTHER',
                    'AUNT',
                    'UNCLE',
                    'BROTHER',
                    'SISTER',
                    'GRANDFATHER',
                    'GRANDMOTHER',
                    'GREAT_GRANDFATHER',
                    'GREAT_GRANDMOTHER',
                    'LEGAL_GUARDIAN',
                    'OTHER',
                ]),
            ],

            'is_primary_contact' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],
        ];
    }

    /**
     * Validate that the resulting student-guardian pair is unique.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    !$this->exists('student_id')
                    && !$this->exists('guardian_id')
                ) {
                    return;
                }

                if (
                    $validator->errors()->has('student_id')
                    || $validator->errors()->has('guardian_id')
                ) {
                    return;
                }

                $studentGuardian = $this->route('student_guardian');

                $studentId = $this->input(
                    'student_id',
                    $studentGuardian->student_id
                );

                $guardianId = $this->input(
                    'guardian_id',
                    $studentGuardian->guardian_id
                );

                $duplicate = DB::table('student_guardians')
                    ->where('student_id', $studentId)
                    ->where('guardian_id', $guardianId)
                    ->where('id', '!=', $studentGuardian->id)
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add(
                        'guardian_id',
                        'This guardian is already associated with this student.'
                    );
                }
            },
        ];
    }
}
