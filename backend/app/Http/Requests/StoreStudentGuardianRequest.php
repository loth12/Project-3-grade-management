<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentGuardianRequest extends FormRequest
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
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // The association must reference an existing student.
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
            ],

            // The association must reference an existing guardian.
            // A guardian cannot be associated with the same student more than once.
            'guardian_id' => [
                'required',
                'integer',
                'exists:guardians,id',
                Rule::unique('student_guardians', 'guardian_id')
                    ->where('student_id', $this->input('student_id')),
            ],

            // The relationship must be one of the values
            // permitted by the database constraint.
            'relationship' => [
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

            // Indicates whether this guardian is the student's primary contact.
            // If omitted, the database default (false) will be used.
            'is_primary_contact' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],
        ];
    }
}
